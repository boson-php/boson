<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyDecoderInterface;
use Boson\Component\Http\Body\BodyPart;
use Boson\Component\Http\Body\BodyReader;
use Boson\Component\Http\Body\CompoundBodyDecoder;
use Boson\Component\Http\Body\Exception\OutOfMemoryException;
use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Body\MultipartDecoder;
use Boson\Component\Http\Body\SpecializedBodyDecoderInterface;
use Boson\Component\Http\Body\Tests\Stub\MultipartBody;
use Boson\Component\Http\Component\Headers\HeaderReaderInterface;
use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Component\Http\Request;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\MessageInterface;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class MultipartDecoderTest
{
    public function testPartsAreCreatedInTheirOrder(): void
    {
        $body = "--B\r\nA: 1\r\n\r\nfirst\r\n--B\r\nB: 2\r\n\r\nsecond\r\n--B--";

        Assert::same(self::parts($body), [
            [['a' => ['1']], 'first'],
            [['b' => ['2']], 'second'],
        ]);
    }

    public function testHeaderNamesAreLowerCasedAndValuesAreTrimmed(): void
    {
        $body = "--B\r\nContent-Type:  Text/Plain \r\nX-Empty:\r\nX-Colon: a:b\r\n\r\ncontent\r\n--B--";

        Assert::same(self::parts($body), [
            [['content-type' => ['Text/Plain'], 'x-empty' => [''], 'x-colon' => ['a:b']], 'content'],
        ]);
    }

    public function testValuesOfRepeatedHeaderAreKept(): void
    {
        $body = "--B\r\nX-Custom: 1\r\nx-custom: 2\r\n\r\ncontent\r\n--B--";

        Assert::same(self::parts($body), [[['x-custom' => ['1', '2']], 'content']]);
    }

    /**
     * Regression: The integer-like names were treated as the indexes
     * of a list of the values, so the part was rejected.
     */
    public function testHeaderNameMayBeNumeric(): void
    {
        $body = "--B\r\n0: zero\r\n1: one\r\n0: again\r\n\r\ncontent\r\n--B--";

        Assert::same(self::parts($body), [[[0 => ['zero', 'again'], 1 => ['one']], 'content']]);
    }

    public function testFoldedHeaderIsJoined(): void
    {
        $body = "--B\r\nContent-Disposition: form-data;\r\n name=\"a\";\r\n\tfilename=\"b\"\r\nX: 1\r\n\r\ncontent\r\n--B--";

        Assert::same(self::parts($body), [
            [['content-disposition' => ['form-data; name="a"; filename="b"'], 'x' => ['1']], 'content'],
        ]);
    }

    public function testHeaderValueMayContainNonAsciiCharacters(): void
    {
        $body = "--B\r\nContent-Disposition: form-data; name=\"имя\"\r\n\r\nзначение\r\n--B--";

        Assert::same(self::parts($body), [
            [['content-disposition' => ['form-data; name="имя"']], 'значение'],
        ]);
    }

    public function testPartWithoutHeaders(): void
    {
        Assert::same(self::parts("--B\r\n\r\ncontent\r\n--B--"), [[[], 'content']]);
    }

    public function testPartWithoutHeadersAndContent(): void
    {
        Assert::same(self::parts("--B\r\n\r\n--B--"), [[[], '']]);
        Assert::same(self::parts("--B\r\n\r\n\r\n--B--"), [[[], '']]);
    }

    public function testPartWithoutContent(): void
    {
        Assert::same(self::parts("--B\r\nA: 1\r\n\r\n--B--"), [[['a' => ['1']], '']]);
        Assert::same(self::parts("--B\r\nA: 1\r\n\r\n\r\n--B--"), [[['a' => ['1']], '']]);
        Assert::same(self::parts("--B\r\nA: 1\r\nB: 2\r\n\r\n--B--"), [[['a' => ['1'], 'b' => ['2']], '']]);
    }

    public function testContentKeepsItsLineBreaks(): void
    {
        $body = "--B\r\nA: 1\r\n\r\n\r\nx\r\n\r\ny\r\n\r\n--B--";

        Assert::same(self::parts($body), [[['a' => ['1']], "\r\nx\r\n\r\ny\r\n"]]);
    }

    public function testContentIsBinarySafe(): void
    {
        $content = "\0\xFF\r\n&=%20+" . \random_bytes(64);

        Assert::same(self::parts("--B\r\nA: 1\r\n\r\n" . $content . "\r\n--B--"), [[['a' => ['1']], $content]]);
    }

    /**
     * Regression: The closing boundary followed by a text
     * ended the body, so the rest of the parts was lost.
     */
    #[DataSet(["x --B\r\n--Bx\r\n--B-"], 'boundary inside a line and as a prefix')]
    #[DataSet(["x\r\n--B--y\r\nz"], 'closing boundary as a prefix')]
    #[DataSet(["x\r\n--B-- y"], 'closing boundary followed by a text')]
    #[DataSet(["x\r\n--B y"], 'boundary followed by a text')]
    #[DataSet(["x\r\n --B\r\ny\r\n --B--"], 'boundary after a whitespace')]
    public function testContentMayContainTheBoundaryInsideLine(string $content): void
    {
        $body = "--B\r\nA: 1\r\n\r\n" . $content . "\r\n--B\r\nB: 2\r\n\r\nlast\r\n--B--";

        Assert::same(self::parts($body), [
            [['a' => ['1']], $content],
            [['b' => ['2']], 'last'],
        ]);
    }

    #[DataSet(["--B \t\r\nA: 1\r\n\r\ncontent\r\n--B--"], 'after the boundary')]
    #[DataSet(["--B\r\nA: 1\r\n\r\ncontent\r\n--B-- \t"], 'after the closing boundary')]
    #[DataSet(["--B\r\nA: 1\r\n\r\ncontent\r\n--B-- \t\r\n"], 'before the line break of the closing boundary')]
    public function testBoundaryMayBeFollowedByWhitespaces(string $body): void
    {
        Assert::same(self::parts($body), [[['a' => ['1']], 'content']]);
    }

    public function testTextAroundTheBoundariesIsIgnored(): void
    {
        $body = "preamble\r\n--B\r\nA: 1\r\n\r\ncontent\r\n--B--\r\nepilogue\r\n--B\r\nB: 2\r\n\r\nignored\r\n--B--";

        Assert::same(self::parts($body), [[['a' => ['1']], 'content']]);
    }

    public function testBoundaryMayStartTheBodyOnly(): void
    {
        // The second character of the body cannot be preceded by a line break
        $body = "\n--B\r\n\r\nskipped\r\n--B\r\nA: 1\r\n\r\ncontent\r\n--B--";

        Assert::same(self::parts($body), [[['a' => ['1']], 'content']]);
    }

    public function testEmptyBodyHasNoParts(): void
    {
        Assert::same(self::parts(''), []);
    }

    public function testClosingBoundaryOnlyHasNoParts(): void
    {
        Assert::same(self::parts('--B--'), []);
        Assert::same(self::parts("--B--\r\n"), []);
    }

    #[DataSet(['multipart/form-data; boundary=xyz'], 'plain')]
    #[DataSet(['multipart/form-data; boundary="xyz"'], 'quoted')]
    #[DataSet(['multipart/mixed; charset=UTF-8; BOUNDARY=xyz; x=1'], 'between other parameters')]
    #[DataSet(['multipart/form-data; x-boundary=B; boundary=xyz'], 'after a parameter with the similar name')]
    #[DataSet(['multipart/form-data; charset="boundary=B"; boundary=xyz'], 'after a parameter with the similar value')]
    #[DataSet(['boundary=B; boundary=xyz'], 'without the type of the body')]
    public function testBoundaryOfContentTypeIsUsed(string $contentType): void
    {
        $body = "--xyz\r\nA: 1\r\n\r\n--B\r\n--xyz--";

        Assert::same(self::parts($body, $contentType), [[['a' => ['1']], '--B']]);
    }

    public function testCaseOfBoundaryIsKept(): void
    {
        $body = "--Mixed\r\nA: 1\r\n\r\n--mixed\r\n--MIXED--\r\n--Mixed--";

        Assert::same(self::parts($body, 'multipart/form-data; boundary=Mixed'), [[['a' => ['1']], "--mixed\r\n--MIXED--"]]);
    }

    public function testBodyIsReadFromChunks(): void
    {
        $body = (static function (): \Generator {
            yield from \str_split("--B\r\nA: 1\r\n\r\ncontent\r\n--B--", 2);
        })();

        Assert::same(self::parts($body), [[['a' => ['1']], 'content']]);
    }

    #[DataSet(['multipart/form-data; boundary=B'], 'form data')]
    #[DataSet(['multipart/mixed; boundary=B'], 'mixed')]
    #[DataSet(['Multipart/Related ; boundary="B"'], 'mixed case with a space')]
    #[DataSet(['multipart/form-data'], 'without boundary')]
    public function testIsDecodableWithMultipartContentType(string $contentType): void
    {
        Assert::true(new MultipartDecoder()->isDecodable(MultipartBody::request('', $contentType)));
    }

    #[DataSet(['application/x-www-form-urlencoded'], 'another type')]
    #[DataSet(['multipart'], 'type without subtype')]
    #[DataSet(['text/multipart; boundary=B'], 'subtype')]
    #[DataSet(['text/plain; x=multipart/form-data'], 'type in parameter')]
    #[DataSet([''], 'empty')]
    public function testIsDecodableWithAnotherContentType(string $contentType): void
    {
        Assert::false(new MultipartDecoder()->isDecodable(MultipartBody::request('', $contentType)));
    }

    public function testIsDecodableWithMissingContentType(): void
    {
        Assert::false(new MultipartDecoder()->isDecodable(new Request()));
    }

    /**
     * The part that is not a field of a form is a part like any other one.
     */
    public function testEachPartIsReturnedWithItsHeaders(): void
    {
        $request = new Request(
            method: 'QUERY',
            headers: ['content-type' => 'multipart/form-data; boundary=AAAA'],
            body: \implode("\r\n", [
                '--AAAA',
                'content-disposition: inline',
                'content-type: application/json',
                '',
                '{"example": "asd"}',
                '--AAAA--',
            ]),
        );

        $parts = new MultipartDecoder()->decode($request);

        Assert::count($parts, 1);
        Assert::instanceOf($parts[0], BodyPart::class);
        Assert::same($parts[0]->headers->toArray(), [
            'content-disposition' => ['inline'],
            'content-type' => ['application/json'],
        ]);
        Assert::same($parts[0]->body, '{"example": "asd"}');
    }

    public function testBodyOfPartIsDecodedByGivenDecoder(): void
    {
        $json = new class implements SpecializedBodyDecoderInterface {
            public function isDecodable(MessageInterface $message): bool
            {
                return $message->headers->first('content-type') === 'application/json';
            }

            public function decode(MessageInterface $message): mixed
            {
                return \json_decode((string) $message->body, true, flags: \JSON_THROW_ON_ERROR);
            }
        };

        $body = "--B\r\nContent-Type: application/json\r\n\r\n{\"example\": \"asd\"}\r\n"
            . "--B\r\nContent-Type: text/plain\r\n\r\n{\"example\": \"asd\"}\r\n--B--";

        $parts = new MultipartDecoder(new CompoundBodyDecoder([$json]))
            ->decode(MultipartBody::request($body));

        Assert::same($parts[0]->body, ['example' => 'asd']);
        Assert::same($parts[0]->headers->first('content-type'), 'application/json');
        Assert::same($parts[1]->body, '{"example": "asd"}');
    }

    public function testDecoderOfPartsReceivesPartAsMessage(): void
    {
        $recorder = new class implements BodyDecoderInterface {
            /**
             * @var list<array{array<array-key, list<string>>, mixed}>
             */
            public array $messages = [];

            public function decode(MessageInterface $message): string
            {
                $this->messages[] = [$message->headers->toArray(), $message->body];

                return 'decoded';
            }
        };

        $parts = new MultipartDecoder($recorder)
            ->decode(MultipartBody::request("--B\r\nA: 1\r\n\r\nfirst\r\n--B\r\nB: 2\r\n\r\nsecond\r\n--B--"));

        Assert::same($recorder->messages, [
            [['a' => ['1']], 'first'],
            [['b' => ['2']], 'second'],
        ]);
        Assert::same([$parts[0]->body, $parts[1]->body], ['decoded', 'decoded']);
        Assert::same($parts[1]->headers->toArray(), ['b' => ['2']]);
    }

    public function testPartsOfPartAreDecodedByNestedDecoder(): void
    {
        $nested = "--N\r\nA: 1\r\n\r\nfirst\r\n--N\r\nA: 2\r\n\r\nsecond\r\n--N--";
        $body = "--B\r\nContent-Type: multipart/mixed; boundary=N\r\n\r\n" . $nested . "\r\n"
            . "--B\r\nContent-Type: text/plain\r\n\r\nplain\r\n--B--";

        $decoder = new MultipartDecoder(new CompoundBodyDecoder([new MultipartDecoder()]));

        [$first, $second] = $decoder->decode(MultipartBody::request($body));

        Assert::true(\is_array($first->body));
        Assert::count($first->body, 2);
        Assert::instanceOf($first->body[0], BodyPart::class);
        Assert::same([$first->body[0]->body, $first->body[1]->body], ['first', 'second']);
        Assert::same($second->body, 'plain');
    }

    public function testPartsOfPartAreNotDecodedByDefault(): void
    {
        $nested = "--N\r\nA: 1\r\n\r\nfirst\r\n--N--";
        $body = "--B\r\nContent-Type: multipart/mixed; boundary=N\r\n\r\n" . $nested . "\r\n--B--";

        [$part] = new MultipartDecoder()->decode(MultipartBody::request($body));

        Assert::same($part->body, $nested);
    }

    public function testErrorOfDecoderOfPartsIsNotSuppressed(): never
    {
        $nested = "--N\r\nA: 1\r\n\r\nunclosed";
        $body = "--B\r\nContent-Type: multipart/mixed; boundary=N\r\n\r\n" . $nested . "\r\n--B--";

        $decoder = new MultipartDecoder(new CompoundBodyDecoder([new MultipartDecoder()]));

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_ENDLESS_BODY);

        $decoder->decode(MultipartBody::request($body));
    }

    public function testGivenHeaderReaderIsUsed(): void
    {
        $contentType = new class implements HeaderReaderInterface {
            public function read(HeadersInterface $headers): ParameterizedHeader
            {
                return new ParameterizedHeader('multipart/form-data', [
                    'boundary' => (string) $headers->first('content-type'),
                ]);
            }
        };

        $factory = new MultipartDecoder(contentType: $contentType);
        $result = [];

        foreach ($factory->decode(MultipartBody::request("--xyz\r\n\r\ncontent\r\n--xyz--", 'xyz')) as $part) {
            $result[] = $part->body;
        }

        Assert::same($result, ['content']);
    }

    #[DataSet(['multipart/form-data'], 'without parameters')]
    #[DataSet(['multipart/form-data; charset=UTF-8'], 'another parameter')]
    #[DataSet(['multipart/form-data; boundary='], 'empty')]
    #[DataSet(['multipart/form-data; boundary=""'], 'empty quoted')]
    #[DataSet(['multipart/form-data; boundary="B'], 'unclosed quote')]
    #[DataSet(['multipart/form-data; x-boundary=B'], 'parameter with the similar name')]
    #[DataSet([''], 'empty header')]
    public function testMissingBoundaryIsRejected(string $contentType): never
    {
        $request = MultipartBody::request("--B\r\n\r\ncontent\r\n--B--", $contentType);

        Expect::exception(ParsingException::class)
            ->withMessage('The boundary of the multipart request body is not defined by its content type')
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        new MultipartDecoder()->decode($request);
    }

    public function testMissingContentTypeIsRejected(): never
    {
        Expect::exception(ParsingException::class);

        new MultipartDecoder()->decode(new Request(body: "--B\r\n\r\ncontent\r\n--B--"));
    }

    public function testTooLargeBodyIsRejectedAtOnce(): never
    {
        $factory = new MultipartDecoder(reader: new BodyReader(maxSize: 8));

        Expect::exception(OutOfMemoryException::class);

        $factory->decode(MultipartBody::request("--B\r\n\r\ncontent\r\n--B--"));
    }

    /**
     * The body is decoded as a whole: An error of any part
     * is reported before the parts are returned.
     */
    public function testErrorOfLastPartRejectsTheBody(): never
    {
        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_ENDLESS_BODY);

        new MultipartDecoder()
            ->decode(MultipartBody::request("--B\r\nA: 1\r\n\r\ncontent\r\n--B\r\ngarbage"));
    }

    public function testDefaultMaxNumberOfPartsIsAllowed(): void
    {
        $body = \str_repeat("--B\r\n\r\n", MultipartDecoder::DEFAULT_MAX_PARTS) . '--B--';

        Assert::count(new MultipartDecoder()->decode(MultipartBody::request($body)), 1020);
    }

    /**
     * Regression: The number of the parts was not limited, so a body
     * of the allowed size could exhaust the memory.
     */
    public function testTooManyPartsAreRejected(): never
    {
        $body = \str_repeat("--B\r\n\r\n", MultipartDecoder::DEFAULT_MAX_PARTS + 1) . '--B--';

        Expect::exception(ParsingException::class)
            ->withMessage('Request body exceeds available 1020 parts')
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_PARTS);

        new MultipartDecoder()->decode(MultipartBody::request($body));
    }

    public function testGivenMaxNumberOfPartsIsUsed(): void
    {
        $decoder = new MultipartDecoder(maxParts: 2);

        Assert::count($decoder->decode(MultipartBody::request("--B\r\n\r\n--B\r\n\r\n--B--")), 2);
    }

    public function testMoreThanGivenNumberOfPartsIsRejected(): never
    {
        $decoder = new MultipartDecoder(maxParts: 2);

        Expect::exception(ParsingException::class)
            ->withMessage('Request body exceeds available 2 parts');

        $decoder->decode(MultipartBody::request("--B\r\n\r\n--B\r\n\r\n--B\r\n\r\n--B--"));
    }

    public function testPartsAfterTheLimitAreNotDecoded(): never
    {
        $decoder = new MultipartDecoder(maxParts: 1);

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_PARTS);

        // The second part would be rejected as a malformed one
        $decoder->decode(MultipartBody::request("--B\r\n\r\n--B\r\ngarbage\r\n\r\n--B--"));
    }

    public function testMaxNumberOfHeadersIsAllowed(): void
    {
        $body = "--B\r\n" . \str_repeat("X: 1\r\n", 100) . "\r\ncontent\r\n--B--";

        [$part] = new MultipartDecoder()->decode(MultipartBody::request($body));

        Assert::count($part->headers, 100);
    }

    /**
     * Regression: The number of the headers of a part was not limited,
     * so a body of the allowed size could exhaust the memory.
     */
    public function testTooManyHeadersAreRejected(): never
    {
        $body = "--B\r\n" . \str_repeat("X: 1\r\n", 101) . "\r\ncontent\r\n--B--";

        Expect::exception(ParsingException::class)
            ->withMessage('A part of the request body exceeds available 100 headers')
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        new MultipartDecoder()->decode(MultipartBody::request($body));
    }

    public function testPartsAreList(): void
    {
        $parts = new MultipartDecoder()
            ->decode(MultipartBody::request("--B\r\n\r\na\r\n--B\r\n\r\nb\r\n--B\r\n\r\nc\r\n--B--"));

        Assert::true(\array_is_list($parts));
        Assert::count($parts, 3);
    }

    #[DataProvider('endlessBodies')]
    public function testEndlessBodyIsRejected(string $body): never
    {
        Expect::exception(ParsingException::class)
            ->withMessage('Unclosed (endless) request body')
            ->withCode(ParsingException::ERROR_CODE_ENDLESS_BODY);

        self::parts($body);
    }

    /**
     * @return iterable<non-empty-string, array{string}>
     */
    public static function endlessBodies(): iterable
    {
        yield 'without closing boundary' => ["--B\r\nA: 1\r\n\r\ncontent\r\n"];
        yield 'cut in the content' => ["--B\r\nA: 1\r\n\r\ncont"];
        yield 'cut in the headers' => ["--B\r\nA: "];
        yield 'cut after the boundary line' => ["--B\r\n"];
        yield 'cut in the closing boundary' => ["--B\r\nA: 1\r\n\r\ncontent\r\n--B-"];
        yield 'cut after the next boundary' => ["--B\r\nA: 1\r\n\r\ncontent\r\n--B"];
        yield 'cut in the line break of the next boundary' => ["--B\r\nA: 1\r\n\r\ncontent\r\n--B\r"];
        yield 'closing boundary followed by a text' => ["--B\r\nA: 1\r\n\r\ncontent\r\n--B--x"];
    }

    #[DataProvider('invalidBodies')]
    public function testInvalidBodyIsRejected(string $body): never
    {
        Expect::exception(ParsingException::class)
            ->withMessage('Malformed request body')
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        self::parts($body);
    }

    /**
     * @return iterable<non-empty-string, array{string}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'without boundary' => ['just a text'];
        yield 'cut in the first boundary' => ['--'];
        yield 'first boundary only' => ['--B'];
        yield 'another boundary' => ["--C\r\nA: 1\r\n\r\ncontent\r\n--C--"];
        yield 'boundary in the middle of a line' => ["x--B\r\n\r\ncontent\r\nx--B--"];
        yield 'line feeds instead of line breaks' => ["--B\nA: 1\n\ncontent\n--B--\n"];
        yield 'header without colon' => ["--B\r\ngarbage\r\nA: 1\r\n\r\ncontent\r\n--B--"];
        yield 'header without name' => ["--B\r\n: value\r\n\r\ncontent\r\n--B--"];
        yield 'whitespace after the header name' => ["--B\r\nA : 1\r\n\r\ncontent\r\n--B--"];
        yield 'whitespace before the first header' => ["--B\r\n A: 1\r\n\r\ncontent\r\n--B--"];
        yield 'control character in the header value' => ["--B\r\nA: \x01\r\n\r\ncontent\r\n--B--"];
        yield 'headers without the empty line' => ["--B\r\nA: 1\r\n--B--"];
        yield 'boundaries without the empty line' => ["--B\r\n--B--"];
    }

    /**
     * The boundary with a colon looks like a header of the part.
     */
    public function testBoundariesWithoutTheEmptyLineAreRejected(): never
    {
        $body = "--a:b\r\n--a:b\r\nX: 1\r\n\r\ncontent\r\n--a:b--";

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_INVALID_BODY);

        self::parts($body, 'multipart/form-data; boundary="a:b"');
    }

    /**
     * @param string|iterable<mixed, string> $body
     *
     * @return list<array{array<array-key, list<string>>, string}>
     */
    private static function parts(string|iterable $body, string $contentType = MultipartBody::CONTENT_TYPE): array
    {
        $result = [];

        $parts = new MultipartDecoder()
            ->decode(MultipartBody::request($body, $contentType));

        foreach ($parts as $part) {
            $result[] = [$part->headers->toArray(), $part->body];
        }

        return $result;
    }
}
