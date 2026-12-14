<?php

declare(strict_types=1);

namespace Boson\Component\Http;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Exception\InvalidBodyException;
use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Contracts\Http\MessageInterface;

/**
 * An immutable HTTP message: The headers and the body that are common
 * to a {@see Request} and a {@see Response}. The "with" methods return
 * the modified copy.
 *
 * The body is either a string or the string chunks: A list of them or
 * a sequence that is read on demand. The type of the body is specified
 * using the `TBody` template, which is a string by default.
 *
 * The message does not copy the body, so the sequence of the chunks is
 * shared between the copies of the message. Note that the sequence that
 * cannot be rewound (like a {@see \Generator}) is read only once.
 *
 * @phpstan-import-type HeaderValuesType from HeadersMap
 * @phpstan-import-type HeadersListType from HeadersMap
 *
 * @template-covariant TBody of string|list<string>|\Traversable<mixed, string> = string
 *
 * @template-implements MessageInterface<TBody>
 */
abstract readonly class Message implements MessageInterface
{
    /**
     * The headers of the message, the "with" methods of the message
     * return its copy with the modified ones.
     */
    public HeadersMap $headers;

    /**
     * @param HeadersListType $headers The header names and their
     *        values: A value or a list of the values
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     * @throws InvalidBodyException in case of the body is an array
     *         which is not a list of the chunks
     */
    public function __construct(
        iterable $headers = [],
        /**
         * @var TBody
         */
        public string|iterable $body = '',
    ) {
        // The array with the keys is the data passed instead of the body
        // by mistake, while its values would be sent as the chunks
        if (\is_array($body) && !\array_is_list($body)) {
            throw InvalidBodyException::becauseBodyIsNotList();
        }

        $this->headers = HeadersMap::from($headers);
    }

    /**
     * Returns a copy with the headers replacing all the existing ones.
     *
     * @api
     *
     * @param HeadersListType $headers The header names and their
     *        values: A value or a list of the values
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public function withHeaders(iterable $headers): static
    {
        return clone($this, ['headers' => HeadersMap::from($headers)]);
    }

    /**
     * Returns a copy with the values replacing the existing
     * values of the header, the empty list removes the header.
     *
     * @api
     *
     * @param HeaderValuesType $values
     *
     * @throws InvalidHeaderNameException in case of the header name is invalid
     * @throws InvalidHeaderValueException in case of a header value is invalid
     */
    public function withHeader(string $name, string|int|iterable $values): static
    {
        return clone($this, ['headers' => $this->headers->withHeader($name, $values)]);
    }

    /**
     * Returns a copy with the value added to the existing
     * values of the header.
     *
     * @api
     *
     * @throws InvalidHeaderNameException in case of the header name is invalid
     * @throws InvalidHeaderValueException in case of the header value is invalid
     */
    public function withAddedHeader(string $name, string|int $value): static
    {
        return clone($this, ['headers' => $this->headers->withAddedHeader($name, $value)]);
    }

    /**
     * Returns a copy without the header.
     *
     * @api
     */
    public function withoutHeader(string $name): static
    {
        $headers = $this->headers->withoutHeader($name);

        if ($headers === $this->headers) {
            return $this;
        }

        return clone($this, ['headers' => $headers]);
    }

    /**
     * Returns a copy with the given body, which may
     * be of a type other than the current one.
     *
     * @api
     *
     * @template TGivenBody of string|list<string>|\Traversable<mixed, string>
     *
     * @param TGivenBody $body
     *
     * @return self<TGivenBody>
     * @throws InvalidBodyException in case of the body is an array
     *         which is not a list of the chunks
     */
    abstract public function withBody(string|iterable $body): self;
}
