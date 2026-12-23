<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyPart;
use Boson\Component\Http\Body\CompoundBodyDecoder;
use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Body\MultipartDecoder;
use Boson\Component\Http\Body\Tests\Stub\MultipartBody;
use Boson\Component\Http\Body\Tests\Stub\RecordingBodyDecoder;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class CompoundBodyDecoderTest
{
    public function testFirstSuitableDecoderIsUsed(): void
    {
        $unsuitable = new RecordingBodyDecoder(isDecodable: false, body: 'unsuitable');
        $first = new RecordingBodyDecoder(isDecodable: true, body: 'first');
        $second = new RecordingBodyDecoder(isDecodable: true, body: 'second');

        $body = new CompoundBodyDecoder([$unsuitable, $first, $second])
            ->decode(new Request());

        Assert::same($body, 'first');
        Assert::same([$unsuitable->checks, $unsuitable->decodes], [1, 0]);
        Assert::same([$first->checks, $first->decodes], [1, 1]);
        Assert::same([$second->checks, $second->decodes], [0, 0]);
    }

    public function testNullOfDecoderIsReturned(): void
    {
        $decoder = new CompoundBodyDecoder([new RecordingBodyDecoder(isDecodable: true)]);

        Assert::null($decoder->decode(new Request(body: 'raw')));
    }

    /**
     * Regression: The body of an unsupported type was replaced by an empty
     * array, so it could not be distinguished from an empty form.
     */
    public function testBodyIsReturnedAsIsWithoutSuitableDecoder(): void
    {
        $decoder = new CompoundBodyDecoder([new RecordingBodyDecoder(isDecodable: false, body: 'decoded')]);

        Assert::same($decoder->decode(new Request(body: 'raw')), 'raw');
        Assert::same($decoder->decode(new Request(body: ['ra', 'w'])), ['ra', 'w']);
    }

    public function testBodyIsReturnedAsIsWithoutDecoders(): void
    {
        Assert::same(new CompoundBodyDecoder()->decode(new Request(body: 'raw')), 'raw');
        Assert::same(new CompoundBodyDecoder([])->decode(new BodyPart(body: 42)), 42);
    }

    public function testDecodersAreAcceptedAsIterator(): void
    {
        $decoders = new \ArrayIterator(['key' => new RecordingBodyDecoder(isDecodable: true, body: 'decoded')]);

        Assert::same(new CompoundBodyDecoder($decoders)->decode(new Request()), 'decoded');
    }

    public function testDecodersWithTheSameKeyAreKept(): void
    {
        $decoders = (static function (): \Generator {
            yield 'key' => new RecordingBodyDecoder(isDecodable: true, body: 'first');
            yield 'key' => new RecordingBodyDecoder(isDecodable: true, body: 'second');
        })();

        Assert::same(new CompoundBodyDecoder($decoders)->decode(new Request()), 'first');
    }

    /**
     * Regression: An error of a decoder was suppressed, so a malformed
     * body could not be distinguished from an empty one.
     */
    public function testErrorOfSuitableDecoderIsNotSuppressed(): never
    {
        $failed = new RecordingBodyDecoder(isDecodable: true, error: ParsingException::becauseEndlessBody());
        $next = new RecordingBodyDecoder(isDecodable: true, body: 'decoded');

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_ENDLESS_BODY);

        new CompoundBodyDecoder([$failed, $next])->decode(new Request());
    }

    public function testDecodersAreSelectedByContentType(): void
    {
        $decoder = new CompoundBodyDecoder([new FormUrlEncodedDecoder(), new MultipartDecoder()]);

        $urlEncoded = new Request(headers: ['content-type' => 'application/x-www-form-urlencoded'], body: 'a=1');
        $multipart = MultipartBody::request(MultipartBody::field('b', '2') . MultipartBody::CLOSE);
        $json = new Request(headers: ['content-type' => 'application/json'], body: '{"c":3}');

        $parts = $decoder->decode($multipart);

        Assert::same($decoder->decode($urlEncoded), ['a' => '1']);
        Assert::true(\is_array($parts));
        Assert::instanceOf($parts[0], BodyPart::class);
        Assert::same($parts[0]->body, '2');
        Assert::same($decoder->decode($json), '{"c":3}');
    }

    public function testDecodersAreNested(): void
    {
        $parts = new CompoundBodyDecoder([new FormUrlEncodedDecoder()]);
        $decoder = new CompoundBodyDecoder([new FormUrlEncodedDecoder(), new MultipartDecoder($parts)]);

        $body = MultipartBody::part('Content-Type: application/x-www-form-urlencoded', 'user[name]=John')
            . MultipartBody::part('Content-Type: text/plain', 'user[name]=John')
            . MultipartBody::CLOSE;

        $result = $decoder->decode(MultipartBody::request($body));

        Assert::true(\is_array($result));
        Assert::same($result[0]->body, ['user' => ['name' => 'John']]);
        Assert::same($result[1]->body, 'user[name]=John');
    }

    public function testMalformedMultipartBodyIsRejected(): never
    {
        $decoder = new CompoundBodyDecoder([new FormUrlEncodedDecoder(), new MultipartDecoder()]);

        Expect::exception(ParsingException::class);

        $decoder->decode(MultipartBody::request('not a multipart body'));
    }

    /**
     * Regression: A multipart request without the boundary
     * could not be distinguished from an empty form.
     */
    public function testMultipartBodyWithoutBoundaryIsRejected(): never
    {
        $decoder = new CompoundBodyDecoder([new FormUrlEncodedDecoder(), new MultipartDecoder()]);
        $request = MultipartBody::request(MultipartBody::field('a', '1') . MultipartBody::CLOSE, 'multipart/form-data');

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        $decoder->decode($request);
    }
}
