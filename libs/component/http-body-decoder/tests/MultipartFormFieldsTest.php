<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyPart;
use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Body\FormFieldsComposer;
use Boson\Component\Http\Body\FormUrlEncodedDecoder;
use Boson\Component\Http\Body\MultipartDecoder;
use Boson\Component\Http\Body\Tests\Stub\MultipartBody;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\Rfc9110ParameterizedHeaderFactory;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

/**
 * The fields of a form composed from the parts of its "multipart/form-data"
 * body, the same way a framework bridge fills the `$_POST` superglobal.
 */
#[Test]
final class MultipartFormFieldsTest
{
    /**
     * @return array<array-key, mixed>
     */
    private static function decode(Request $request): array
    {
        return new MultipartDecoder()->decode($request)
            |> new FormFieldsComposer()->composeFromParts(...);
    }

    /**
     * @param array<array-key, mixed> $expected
     */
    #[DataProvider('fields')]
    public function testDecode(string $body, array $expected): void
    {
        Assert::same(self::decode(MultipartBody::request($body)), $expected);
    }

    /**
     * @return iterable<non-empty-string, array{string, array<array-key, mixed>}>
     */
    public static function fields(): iterable
    {
        yield 'one field' => [
            MultipartBody::field('a', '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'several fields' => [
            MultipartBody::field('a', '1') . MultipartBody::field('b', '2') . MultipartBody::CLOSE,
            ['a' => '1', 'b' => '2'],
        ];

        yield 'empty value' => [
            MultipartBody::field('a', '') . MultipartBody::CLOSE,
            ['a' => ''],
        ];

        yield 'value with line breaks' => [
            MultipartBody::field('a', "x\r\ny\r\n\r\nz\r\n") . MultipartBody::CLOSE,
            ['a' => "x\r\ny\r\n\r\nz\r\n"],
        ];

        yield 'binary value' => [
            MultipartBody::field('a', "\0\xFF&=%20+;") . MultipartBody::CLOSE,
            ['a' => "\0\xFF&=%20+;"],
        ];

        yield 'value that looks like a boundary' => [
            MultipartBody::field('a', "--Bx\r\n--B--y") . MultipartBody::field('b', '2') . MultipartBody::CLOSE,
            ['a' => "--Bx\r\n--B--y", 'b' => '2'],
        ];

        yield 'repeated name' => [
            MultipartBody::field('a', '1') . MultipartBody::field('a', '2') . MultipartBody::CLOSE,
            ['a' => '2'],
        ];

        yield 'numeric name' => [
            MultipartBody::field('5', 'five') . MultipartBody::CLOSE,
            [5 => 'five'],
        ];

        yield 'non-ASCII name' => [
            MultipartBody::field('имя', 'значение') . MultipartBody::CLOSE,
            ['имя' => 'значение'],
        ];

        yield 'extra headers of the part' => [
            MultipartBody::part("X-Custom: 1\r\nContent-Disposition: form-data; name=\"a\"\r\nContent-Type: text/plain", '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'header and parameter in upper case' => [
            MultipartBody::part('CONTENT-DISPOSITION: FORM-DATA; NAME="a"', '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'whitespaces in the disposition' => [
            MultipartBody::part('Content-Disposition:form-data ;  name = "a"', '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'unquoted name' => [
            MultipartBody::part('Content-Disposition: form-data; name=a ; x=1', '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'name after another parameter' => [
            MultipartBody::part('Content-Disposition: form-data; x="name=z"; name="a"', '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'name with a semicolon' => [
            MultipartBody::field('a;b', '1') . MultipartBody::CLOSE,
            ['a;b' => '1'],
        ];

        yield 'name with a backslash' => [
            MultipartBody::field('a\\b\\\\c', '1') . MultipartBody::CLOSE,
            ['a\\b\\\\c' => '1'],
        ];

        yield 'name ending with a backslash' => [
            MultipartBody::field('a\\', '1') . MultipartBody::CLOSE,
            ['a\\' => '1'],
        ];

        yield 'name with the encoded quote' => [
            MultipartBody::field('a%22b', '1') . MultipartBody::CLOSE,
            ['a"b' => '1'],
        ];

        yield 'long name' => [
            MultipartBody::field(\str_repeat('a', 100_000), '1') . MultipartBody::CLOSE,
            [\str_repeat('a', 100_000) => '1'],
        ];

        yield 'folded disposition' => [
            MultipartBody::part("Content-Disposition: form-data;\r\n name=\"a\"", '1') . MultipartBody::CLOSE,
            ['a' => '1'],
        ];

        yield 'empty body' => ['', []];

        yield 'closing boundary only' => [MultipartBody::CLOSE, []];
    }

    /**
     * @param list<array{string, string}> $fields
     */
    #[DataProvider('forms')]
    public function testFieldsAreTheSameAsUrlEncodedOnes(array $fields): void
    {
        $multipart = '';
        $urlEncoded = [];

        foreach ($fields as [$name, $value]) {
            $multipart .= MultipartBody::field($name, $value);
            $urlEncoded[] = \rawurlencode($name) . '=' . \rawurlencode($value);
        }

        $expected = new FormUrlEncodedDecoder()
            ->decode(new Request(body: \implode('&', $urlEncoded)));

        $actual = self::decode(MultipartBody::request($multipart . MultipartBody::CLOSE));

        Assert::same($actual, $expected);
        Assert::notSame($actual, []);
    }

    /**
     * @return iterable<non-empty-string, array{list<array{string, string}>}>
     */
    public static function forms(): iterable
    {
        yield 'plain' => [[['a', '1'], ['b', '2']]];
        yield 'nested' => [[['user[name]', 'John'], ['user[age]', '30']]];
        yield 'deeply nested' => [[['a[b][c]', '1']]];
        yield 'list' => [[['items[]', '1'], ['other', 'x'], ['items[]', '2']]];
        yield 'explicit indexes' => [[['a[5]', '1'], ['a[]', '2'], ['a[5]', '3']]];
        yield 'repeated name' => [[['a', '1'], ['a', '2']]];
        yield 'dot and space' => [[['a.b c', '1']]];
        yield 'unclosed bracket' => [[['a[', '1']]];
        yield 'numeric name' => [[['5', 'five']]];
        yield 'value with special characters' => [[['a', "x&y=z;+%20\r\n"]]];
    }

    /**
     * Regression: The content of an uploaded file was returned as a field.
     */
    #[DataProvider('files')]
    public function testUploadedFileIsNotField(string $disposition): void
    {
        $body = MultipartBody::part('Content-Disposition: ' . $disposition . "\r\nContent-Type: text/plain", 'FILE')
            . MultipartBody::field('a', '1')
            . MultipartBody::CLOSE;

        Assert::same(self::decode(MultipartBody::request($body)), ['a' => '1']);
    }

    /**
     * @return iterable<non-empty-string, array{string}>
     */
    public static function files(): iterable
    {
        yield 'filename' => ['form-data; name="file"; filename="a.txt"'];
        yield 'empty filename' => ['form-data; name="file"; filename=""'];
        yield 'filename before name' => ['form-data; filename="a.txt"; name="file"'];
        yield 'extended filename' => ["form-data; name=\"file\"; filename*=UTF-8''a.txt"];
        yield 'parameter in mixed case' => ['form-data; name="file"; FileName="a.txt"'];
        yield 'name ending with a backslash' => ['form-data; name="file\\"; filename="a.txt"'];
        yield 'filename with a backslash' => ['form-data; name="file"; filename="C:\\dir\\a.txt"'];
        yield 'long filename' => ['form-data; name="file"; filename="' . \str_repeat('a', 100_000) . '.txt"'];
        yield 'long name' => ['form-data; name="' . \str_repeat('a', 100_000) . '"; filename="a.txt"'];
    }

    #[DataSet(['Content-Type: text/plain'], 'without disposition')]
    #[DataSet(['Content-Disposition: attachment; name="a"'], 'another disposition')]
    #[DataSet(['Content-Disposition: form-data'], 'without name')]
    #[DataSet(['Content-Disposition: form-data; name=""'], 'empty name')]
    #[DataSet(['Content-Disposition: form-data; name="a'], 'unclosed name')]
    #[DataSet(['Content-Disposition: form-data; x="name=a"'], 'name inside another parameter')]
    public function testPartWithoutFieldNameIsSkipped(string $headers): void
    {
        $body = MultipartBody::part($headers, '1') . MultipartBody::field('b', '2') . MultipartBody::CLOSE;

        Assert::same(self::decode(MultipartBody::request($body)), ['b' => '2']);
    }

    public function testPartWithoutHeadersIsSkipped(): void
    {
        $body = "--B\r\n\r\n1\r\n" . MultipartBody::field('b', '2') . MultipartBody::CLOSE;

        Assert::same(self::decode(MultipartBody::request($body)), ['b' => '2']);
    }

    public function testFirstDispositionOfPartIsUsed(): void
    {
        $body = MultipartBody::part("Content-Disposition: form-data; name=\"a\"\r\nContent-Disposition: form-data; name=\"b\"", '1')
            . MultipartBody::CLOSE;

        Assert::same(self::decode(MultipartBody::request($body)), ['a' => '1']);
    }

    public function testDecodeStreamedBody(): void
    {
        $body = (static function (): \Generator {
            yield from \str_split(MultipartBody::field('user[name]', 'John') . MultipartBody::CLOSE, 3);
        })();

        Assert::same(self::decode(MultipartBody::request($body)), ['user' => ['name' => 'John']]);
    }

    public function testFieldsAreComposedFromAnyParts(): void
    {
        $parts = (static function (): \Generator {
            yield new BodyPart(['Content-Disposition' => 'form-data; name="a"'], 'first');
            yield new BodyPart(['Content-Disposition' => 'form-data; name="f"; filename="f.txt"'], 'file');
            yield new BodyPart(['Content-Disposition' => 'inline'], 'inline');
            yield new BodyPart(['Content-Disposition' => 'form-data; name="b[]"'], 'second');
        })();

        Assert::same(new FormFieldsComposer()->composeFromParts($parts), ['a' => 'first', 'b' => ['second']]);
    }

    /**
     * The body of a part may be already decoded by the decoder of the parts.
     */
    public function testDecodedBodyOfPartIsKept(): void
    {
        $parts = [
            new BodyPart(['Content-Disposition' => 'form-data; name="json[data]"'], ['example' => 'asd']),
            new BodyPart(['Content-Disposition' => 'form-data; name="json[count]"'], 42),
        ];

        Assert::same(new FormFieldsComposer()->composeFromParts($parts), [
            'json' => ['data' => ['example' => 'asd'], 'count' => 42],
        ]);
    }

    public function testNoFieldsWithoutParts(): void
    {
        Assert::same(new FormFieldsComposer()->composeFromParts([]), []);
    }

    /**
     * Regression: A body without the closing boundary was decoded
     * as if it was complete.
     */
    public function testEndlessBodyIsRejected(): never
    {
        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_ENDLESS_BODY);

        self::decode(MultipartBody::request(MultipartBody::field('a', '1')));
    }

    #[DataSet(['just a text'], 'without boundary')]
    #[DataSet(["--B\r\nContent-Disposition : form-data; name=\"a\"\r\n\r\n1\r\n--B--"], 'whitespace after the header name')]
    #[DataSet(["--B\r\ngarbage\r\n\r\n1\r\n--B--"], 'header without colon')]
    public function testInvalidBodyIsRejected(string $body): never
    {
        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        self::decode(MultipartBody::request($body));
    }

    public function testMissingBoundaryOfContentTypeIsRejected(): never
    {
        $request = MultipartBody::request(MultipartBody::field('a', '1') . MultipartBody::CLOSE, 'multipart/form-data');

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        self::decode($request);
    }

    /**
     * Regression: The fields above the limit were lost silently.
     */
    public function testTooManyFieldsAreRejected(): never
    {
        $body = \str_repeat(MultipartBody::field('a[]', '1'), (int) \ini_get('max_input_vars') + 1);

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_FIELDS);

        self::decode(MultipartBody::request($body . MultipartBody::CLOSE));
    }

    /**
     * Regression: A part without a field name was counted, so a form
     * with the allowed number of fields was rejected.
     */
    public function testPartsWithoutFieldNameAreNotCounted(): void
    {
        $limit = (int) \ini_get('max_input_vars');

        $body = \str_repeat(MultipartBody::field('', 'x'), $limit)
            . MultipartBody::part('Content-Disposition: form-data; name="f"; filename="f.txt"', 'FILE')
            . \str_repeat(MultipartBody::field('a[]', '1'), $limit)
            . MultipartBody::CLOSE;

        $fields = new MultipartDecoder(maxParts: 2 * $limit + 1)->decode(MultipartBody::request($body))
            |> new FormFieldsComposer()->composeFromParts(...);

        Assert::same(\array_keys($fields), ['a']);
        Assert::count((array) $fields['a'], $limit);
    }

    /**
     * A client other than a browser escapes the quote with a backslash.
     */
    public function testGivenHeaderReaderIsUsed(): void
    {
        $body = MultipartBody::field('a\\"b', '1') . MultipartBody::CLOSE;

        $contentDisposition = new ParameterizedHeaderReader(
            name: 'content-disposition',
            factory: new Rfc9110ParameterizedHeaderFactory(),
        );

        $fields = new MultipartDecoder()->decode(MultipartBody::request($body))
            |> new FormFieldsComposer($contentDisposition)->composeFromParts(...);

        Assert::same($fields, ['a"b' => '1']);
    }

    /**
     * Regression: The content of each field was encoded and copied
     * several times while the fields were composed.
     */
    public function testValueIsNotCopiedWhileComposing(): void
    {
        $size = 4 * 1024 * 1024;
        $body = MultipartBody::field('a', \str_repeat('%', $size)) . MultipartBody::CLOSE;
        $request = MultipartBody::request($body);

        \memory_reset_peak_usage();

        $before = \memory_get_usage();
        $fields = self::decode($request);

        Assert::same(\strlen((string) $fields['a']), $size);
        Assert::true(\memory_get_peak_usage() - $before < 2 * $size);
    }
}
