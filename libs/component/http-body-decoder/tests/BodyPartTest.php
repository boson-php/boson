<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyPart;
use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Contracts\Http\MessageInterface;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
final class BodyPartTest
{
    public function testPartIsMessage(): void
    {
        $part = new BodyPart(['Content-Disposition' => 'form-data; name="a"'], 'value');

        Assert::instanceOf($part, MessageInterface::class);
        Assert::same($part->headers->first('content-disposition'), 'form-data; name="a"');
        Assert::same($part->body, 'value');
    }

    public function testPartIsEmptyByDefault(): void
    {
        $part = new BodyPart();

        Assert::same($part->headers->toArray(), []);
        Assert::same($part->body, '');
    }

    #[DataProvider('bodies')]
    public function testBodyOfAnyTypeIsKept(mixed $body): void
    {
        Assert::same(new BodyPart(body: $body)->body, $body);
    }

    /**
     * @return iterable<non-empty-string, array{mixed}>
     */
    public static function bodies(): iterable
    {
        yield 'string' => ['value'];
        yield 'map' => [['example' => 'value']];
        yield 'list of parts' => [[new BodyPart(body: 'nested')]];
        yield 'object' => [new \stdClass()];
        yield 'null' => [null];
        yield 'integer' => [42];
    }

    public function testHeadersMapIsKept(): void
    {
        $headers = new HeadersMap(['Content-Type' => 'text/plain']);

        Assert::same(new BodyPart($headers)->headers, $headers);
    }

    public function testValuesOfRepeatedHeaderAreKept(): void
    {
        $headers = (static function (): \Generator {
            yield 'X-Custom' => '1';
            yield 'x-custom' => '2';
        })();

        Assert::same(new BodyPart($headers)->headers->all('x-custom'), ['1', '2']);
    }

    public function testInvalidHeaderIsRejected(): never
    {
        Expect::exception(InvalidHeaderNameException::class);

        new BodyPart(['Content Disposition' => 'form-data']);
    }
}
