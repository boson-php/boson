<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyReader;
use Boson\Component\Http\Body\Exception\OutOfMemoryException;
use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class FormUrlEncodedDecoderTest
{
    #[DataSet(['application/x-www-form-urlencoded'], 'exact')]
    #[DataSet(['application/x-www-form-urlencoded; charset=UTF-8'], 'with parameter')]
    #[DataSet(['application/x-www-form-urlencoded;charset=UTF-8'], 'with parameter without space')]
    #[DataSet(['application/x-www-form-urlencoded ; charset=UTF-8'], 'with space before parameter')]
    #[DataSet(['application/x-www-form-urlencoded; charset=UTF-8; q=1'], 'with several parameters')]
    #[DataSet(['Application/X-WWW-Form-Urlencoded'], 'mixed case')]
    #[DataSet([' application/x-www-form-urlencoded '], 'with whitespaces')]
    public function testIsDecodableWithCorrectContentType(string $contentType): void
    {
        $request = new Request(headers: ['content-type' => $contentType]);

        Assert::true(new FormUrlEncodedDecoder()->isDecodable($request));
    }

    #[DataSet(['application/json'], 'another type')]
    #[DataSet(['application/x-www-form-urlencoded-extra'], 'longer subtype')]
    #[DataSet(['multipart/form-data; boundary=application/x-www-form-urlencoded'], 'type in parameter')]
    #[DataSet([''], 'empty')]
    public function testIsDecodableWithIncorrectContentType(string $contentType): void
    {
        $request = new Request(headers: ['content-type' => $contentType]);

        Assert::false(new FormUrlEncodedDecoder()->isDecodable($request));
    }

    public function testIsDecodableWithMissingContentType(): void
    {
        Assert::false(new FormUrlEncodedDecoder()->isDecodable(new Request()));
    }

    /**
     * @param array<array-key, mixed> $expected
     */
    #[DataSet(['key=value', ['key' => 'value']], 'simple pair')]
    #[DataSet(['key1=value1&key2=value2', ['key1' => 'value1', 'key2' => 'value2']], 'several pairs')]
    #[DataSet(['items[]=1&items[]=2&items[]=3', ['items' => ['1', '2', '3']]], 'list')]
    #[DataSet(['user[name]=John&user[age]=30', ['user' => ['name' => 'John', 'age' => '30']]], 'nested')]
    #[DataSet(['message=Hello%20World%21', ['message' => 'Hello World!']], 'percent-encoded')]
    #[DataSet(['message=Hello+World', ['message' => 'Hello World']], 'plus as space')]
    #[DataSet(['key=', ['key' => '']], 'empty value')]
    #[DataSet(['key', ['key' => '']], 'without value')]
    #[DataSet(['a=1&a=2', ['a' => '2']], 'repeated name')]
    #[DataSet(['5=five', [5 => 'five']], 'numeric name')]
    #[DataSet(['a.b c=1', ['a_b_c' => '1']], 'name with dot and space')]
    #[DataSet(['a[5]=1&a[]=2&a[5]=3', ['a' => [5 => '3', 6 => '2']]], 'explicit indexes')]
    #[DataSet(['a=b=c', ['a' => 'b=c']], 'equals sign in the value')]
    #[DataSet(['a=1;b=2', ['a' => '1;b=2']], 'semicolon is not a separator')]
    #[DataSet(['a%26b%3Dc=x%26y%3Dz', ['a&b=c' => 'x&y=z']], 'encoded separators')]
    #[DataSet(['a%5Bb%5D=1', ['a' => ['b' => '1']]], 'encoded brackets')]
    #[DataSet(['&&a=1&&', ['a' => '1']], 'empty pairs')]
    #[DataSet(['=1&a=2', ['a' => '2']], 'empty name')]
    #[DataSet(['', []], 'empty body')]
    public function testDecode(string $body, array $expected): void
    {
        $request = new Request(headers: ['content-type' => 'application/x-www-form-urlencoded'], body: $body);

        Assert::same(new FormUrlEncodedDecoder()->decode($request), $expected);
    }

    public function testDecodeStreamedBody(): void
    {
        $body = (static function (): \Generator {
            yield 'user[na';
            yield 'me]=Jo';
            yield 'hn';
        })();

        Assert::same(new FormUrlEncodedDecoder()->decode(new Request(body: $body)), ['user' => ['name' => 'John']]);
    }

    public function testDecodeListOfChunks(): void
    {
        Assert::same(new FormUrlEncodedDecoder()->decode(new Request(body: ['a=1', '&b=2'])), ['a' => '1', 'b' => '2']);
    }

    #[DataSet(['a=1&b=2'], 'plain')]
    #[DataSet(['user[name]=John&user[age]=30&tags[]=a&tags[]=b'], 'nested')]
    #[DataSet(['a.b c=1&a[=2&5=five'], 'special names')]
    #[DataSet(['a=%20x+y%2B&b'], 'encoded values')]
    public function testFieldsAreTheSameAsParsedByPhp(string $body): void
    {
        \parse_str($body, $expected);

        Assert::same(new FormUrlEncodedDecoder()->decode(new Request(body: $body)), $expected);
    }

    /**
     * Regression: The fields above the limit were lost silently.
     */
    public function testTooManyFieldsAreRejected(): never
    {
        $body = \str_repeat('a[]=1&', (int) \ini_get('max_input_vars')) . 'a[]=1';

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_FIELDS);

        new FormUrlEncodedDecoder()->decode(new Request(body: $body));
    }

    /**
     * Regression: The empty fields between the separators were counted,
     * so a form with the allowed number of fields was rejected.
     */
    public function testEmptyFieldsAreNotCounted(): void
    {
        $limit = (int) \ini_get('max_input_vars');
        $body = '&&=x&' . \str_repeat('a[]=1&&', $limit) . '=y&';

        $fields = new FormUrlEncodedDecoder()->decode(new Request(body: $body));

        Assert::same(\array_keys($fields), ['a']);
        Assert::count((array) $fields['a'], $limit);
    }

    /**
     * Regression: A body of the separators only was split into
     * the fields at once and exhausted the memory.
     */
    public function testBodyOfSeparatorsIsNotMaterialized(): void
    {
        $request = new Request(body: \str_repeat('&', 4 * 1024 * 1024));

        \memory_reset_peak_usage();

        $before = \memory_get_usage();
        $fields = new FormUrlEncodedDecoder()->decode($request);

        Assert::same($fields, []);
        Assert::true(\memory_get_peak_usage() - $before < 1024 * 1024);
    }

    public function testBodyOfTooManyFieldsIsNotMaterialized(): void
    {
        $request = new Request(body: \str_repeat('a&', 4 * 1024 * 1024));

        \memory_reset_peak_usage();

        $before = \memory_get_usage();

        try {
            new FormUrlEncodedDecoder()->decode($request);
        } catch (ParsingException) {
            Assert::true(\memory_get_peak_usage() - $before < 1024 * 1024);

            return;
        }

        Assert::fail('The body of too many fields must be rejected');
    }

    public function testTooLargeBodyIsRejected(): never
    {
        $decoder = new FormUrlEncodedDecoder(new BodyReader(maxSize: 8));

        Expect::exception(OutOfMemoryException::class);

        $decoder->decode(new Request(body: 'key=value'));
    }
}
