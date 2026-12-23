<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body;

use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Component\Headers\HeaderReaderInterface;
use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderReader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\WhatWgParameterizedHeaderFactory;
use Boson\Contracts\Http\Exception\InvalidComponentArgumentExceptionInterface;
use Boson\Contracts\Http\MessageInterface;

/**
 * A "multipart" body decoder: Splits the body into its parts according
 * to the RFC 2046 and decodes the body of each part by the given decoder.
 *
 * ```
 * // Content-Type: multipart/form-data; boundary=xyz
 * //
 * // --xyz
 * // Content-Disposition: inline
 * // Content-Type: application/json
 * //
 * // {"example": "value"}
 * // --xyz--
 *
 * $decoder = new MultipartDecoder(new CompoundBodyDecoder([
 *     new JsonDecoder(), // A decoder of your own
 * ]));
 *
 * [$part] = $decoder->decode($request);
 *
 * echo $part->headers->first('content-type'); // "application/json"
 * echo $part->body['example'];                // "value"
 * ```
 *
 * The body of a part is a string in case of the decoder of the parts
 * does not support it. A part with a "multipart" body is decoded only
 * in case of the decoder of the parts contains such a decoder too.
 *
 * The text before the first and after the closing boundary is ignored,
 * and a message with an empty body has no parts.
 *
 * @link https://www.rfc-editor.org/rfc/rfc2046.html#section-5.1.1
 *
 * @api
 *
 * @template-implements SpecializedBodyDecoderInterface<list<BodyPart>>
 */
final readonly class MultipartDecoder implements SpecializedBodyDecoderInterface
{
    /**
     * @var non-empty-lowercase-string
     */
    private const string EXPECTED_CONTENT_TYPE_PREFIX = 'multipart/';

    /**
     * The same as the default number of the parts PHP allows: The sum
     * of its "max_input_vars" and "max_file_uploads" directives.
     *
     * @var int<1, max>
     */
    public const int DEFAULT_MAX_PARTS = 1020;

    /**
     * @var int<1, max>
     */
    private const int MAX_PART_HEADERS = 100;

    public function __construct(
        private BodyDecoderInterface $decoder = new CompoundBodyDecoder(),
        private BodyReader $reader = new BodyReader(),
        /**
         * @var HeaderReaderInterface<ParameterizedHeader>
         */
        private HeaderReaderInterface $contentType = new ParameterizedHeaderReader(
            name: 'content-type',
            factory: new WhatWgParameterizedHeaderFactory(),
        ),
        /**
         * The maximum allowed number of the parts of the body.
         *
         * @var int<0, max>
         */
        private int $maxParts = self::DEFAULT_MAX_PARTS,
    ) {}

    public function isDecodable(MessageInterface $message): bool
    {
        $contentType = $this->contentType->read($message->headers);

        return \str_starts_with($contentType->value ?? '', self::EXPECTED_CONTENT_TYPE_PREFIX);
    }

    /**
     * @throws ParsingException in case of the boundary is missing, the body
     *         does not contain it, is not closed by it, contains too many
     *         parts, or contains a part with the malformed headers
     */
    public function decode(MessageInterface $message): array
    {
        $boundary = $this->contentType->read($message->headers)
            ?->parameters['boundary'] ?? '';

        if ($boundary === '') {
            throw ParsingException::becauseBoundaryIsMissing();
        }

        $body = $this->reader->read($message);
        $result = [];

        foreach (self::split($body, '--' . $boundary) as [$start, $end]) {
            // The parts are small enough to exhaust the memory
            // by their number within the allowed size of the body
            if (\count($result) >= $this->maxParts) {
                throw ParsingException::becauseTooManyParts($this->maxParts);
            }

            $part = self::createPart($body, $start, $end);

            $result[] = new BodyPart($part->headers, $this->decoder->decode($part));
        }

        return $result;
    }

    /**
     * Returns the range of each part of the body: The offsets of its
     * first character and of the one after its last character.
     *
     * @param non-empty-string $delimiter
     *
     * @return \Generator<int, array{int<0, max>, int<0, max>}>
     * @throws ParsingException
     */
    private static function split(string $body, string $delimiter): \Generator
    {
        if ($body === '') {
            return;
        }

        $length = \strlen($delimiter);

        $position = self::tryFindDelimiter($body, $delimiter, 0)
            ?? throw ParsingException::becauseInvalidBody();

        // The closing delimiter is the one followed by the "--"
        while (\substr($body, $position + $length, 2) !== '--') {
            $end = $position + $length;

            // The part starts after the line of the delimiter
            $start = $end + \strspn($body, " \t", $end) + 2;

            $next = self::tryFindDelimiter($body, $delimiter, $start)
                ?? throw ParsingException::becauseEndlessBody();

            // The delimiter follows the previous one
            // without the empty line between them
            if ($next < $start + 2) {
                throw ParsingException::becauseInvalidBody();
            }

            // The line break before the delimiter is not a part of the content
            yield [$start, $next - 2];

            $position = $next;
        }
    }

    /**
     * Returns the offset of the next delimiter, which occupies
     * the whole line, or {@see null} in case of there is no one.
     *
     * @param non-empty-string $delimiter
     * @param int<0, max> $offset
     *
     * @return int<0, max>|null
     */
    private static function tryFindDelimiter(string $body, string $delimiter, int $offset): ?int
    {
        $length = \strlen($delimiter);
        $position = \strpos($body, $delimiter, $offset);

        while ($position !== false) {
            if (self::isDelimiter($body, $position, $length)) {
                return $position;
            }

            $position = \strpos($body, $delimiter, $position + 1);
        }

        return null;
    }

    /**
     * Checks whether the text at the offset is the line of a delimiter,
     * unlike the same text inside the line of a content.
     *
     * @param int<0, max> $position
     * @param int<1, max> $length
     */
    private static function isDelimiter(string $body, int $position, int $length): bool
    {
        if ($position !== 0 && \substr($body, \max(0, $position - 2), 2) !== "\r\n") {
            return false;
        }

        $end = $position + $length;

        // Only the closing delimiter may end the body
        if (\substr($body, $end, 2) === '--') {
            $end += 2 + \strspn($body, " \t", $end + 2);

            return $end === \strlen($body) || \substr($body, $end, 2) === "\r\n";
        }

        // The delimiter may be followed by the whitespaces
        return \substr($body, $end + \strspn($body, " \t", $end), 2) === "\r\n";
    }

    /**
     * @param int<0, max> $start
     * @param int<0, max> $end
     *
     * @return BodyPart<string>
     * @throws ParsingException
     */
    private static function createPart(string $body, int $start, int $end): BodyPart
    {
        [$headers, $content] = self::splitPart($body, $start, $end);

        try {
            return new BodyPart(self::parseHeaders($headers), $content);
        } catch (InvalidComponentArgumentExceptionInterface $e) {
            throw ParsingException::becauseInvalidBody($e);
        }
    }

    /**
     * Returns the lines of the headers and the content of the part.
     *
     * @param int<0, max> $start
     * @param int<0, max> $end
     *
     * @return array{string, string}
     * @throws ParsingException
     */
    private static function splitPart(string $body, int $start, int $end): array
    {
        // The part without the headers starts with the empty line
        if ($start === $end || \substr($body, $start, 2) === "\r\n") {
            return ['', \substr($body, $start + 2, \max(0, $end - $start - 2))];
        }

        $separator = \strpos($body, "\r\n\r\n", $start);

        // The empty line after the end of the part is not the one of the part
        if ($separator !== false && $separator + 4 <= $end) {
            return [
                \substr($body, $start, $separator - $start),
                \substr($body, $separator + 4, $end - $separator - 4),
            ];
        }

        // The line break of the empty line belongs to the next
        // delimiter, in case of the content is missing
        if (\substr($body, $end - 2, 2) === "\r\n") {
            return [\substr($body, $start, $end - $start - 2), ''];
        }

        throw ParsingException::becauseInvalidBody();
    }

    /**
     * @return \Generator<string, string>
     * @throws ParsingException
     */
    private static function parseHeaders(string $headers): \Generator
    {
        if ($headers === '') {
            return;
        }

        // The lines are small enough to exhaust the memory by their number
        if (\substr_count($headers, "\r\n") >= self::MAX_PART_HEADERS) {
            throw ParsingException::becauseTooManyHeaders(self::MAX_PART_HEADERS);
        }

        $lines = [];

        foreach (\explode("\r\n", $headers) as $line) {
            // The line that starts with a whitespace continues the previous one
            if ($lines !== [] && (\str_starts_with($line, ' ') || \str_starts_with($line, "\t"))) {
                $lines[\array_key_last($lines)][1] .= ' ' . \trim($line);

                continue;
            }

            $separator = \strpos($line, ':');

            if ($separator === false) {
                throw ParsingException::becauseInvalidBody();
            }

            $lines[] = [\substr($line, 0, $separator), \substr($line, $separator + 1)];
        }

        // The names are NOT the keys of an array, since PHP
        // casts an integer-like name to an integer
        foreach ($lines as [$name, $value]) {
            yield $name => $value;
        }
    }
}
