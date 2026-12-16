<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component;

use Boson\Component\Http\Component\Headers\HeaderNormalizer;
use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Contracts\Http\Component\HeadersInterface;

/**
 * An immutable collection of the HTTP headers.
 *
 * ```
 * $headers = new HeadersMap([
 *     'Content-Type' => 'text/html',
 *     'Content-Length' => 42,
 *     'Set-Cookie' => ['a=1', 'b=2'],
 * ]);
 * ```
 *
 * Note: The header without values is not defined.
 *
 * @phpstan-type HeaderValuesType string|int|\Stringable|iterable<mixed, string|int|\Stringable>
 * @phpstan-type HeadersListType iterable<array-key, HeaderValuesType>
 *
 * @template-implements \IteratorAggregate<non-empty-lowercase-string, string|\Stringable>
 */
final readonly class HeadersMap implements HeadersInterface, \IteratorAggregate
{
    /**
     * @var array<int|non-empty-lowercase-string, non-empty-list<string|\Stringable>>
     */
    private array $lines;

    /**
     * @param HeadersListType $headers
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public function __construct(iterable $headers = [])
    {
        $this->lines = HeaderNormalizer::normalizeLinesOrFail($headers);
    }

    /**
     * Returns the headers map of the given headers list. An instance
     * of this class is returned as is.
     *
     * @api
     *
     * @param HeadersListType $headers
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public static function from(iterable $headers): self
    {
        if ($headers instanceof self) {
            return $headers;
        }

        return new self($headers);
    }

    /**
     * Returns a copy with the values replacing the existing values
     * of the header, the empty list removes the header.
     *
     * @api
     *
     * @param HeaderValuesType $values
     *
     * @throws InvalidHeaderNameException in case of the header name is invalid
     * @throws InvalidHeaderValueException in case of a header value is invalid
     */
    public function withHeader(string $name, string|int|\Stringable|iterable $values): self
    {
        $normalized = HeaderNormalizer::normalizeNameOrFail($name);
        $values = HeaderNormalizer::normalizeValuesOrFail($normalized, $values);

        if ($values === []) {
            return $this->withoutHeader($name);
        }

        $lines = $this->lines;
        $lines[$normalized] = $values;

        return clone($this, ['lines' => $lines]);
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
    public function withAddedHeader(string $name, string|int|\Stringable $value): self
    {
        $normalized = HeaderNormalizer::normalizeNameOrFail($name);

        $lines = $this->lines;
        $lines[$normalized][] = HeaderNormalizer::normalizeValueOrFail($normalized, $value);

        return clone($this, ['lines' => $lines]);
    }

    /**
     * @api
     */
    public function withoutHeader(string $name): self
    {
        $normalized = HeaderNormalizer::tryNormalizeName($name);

        if ($normalized === null || !\array_key_exists($normalized, $this->lines)) {
            return $this;
        }

        $lines = $this->lines;
        unset($lines[$normalized]);

        return clone($this, ['lines' => $lines]);
    }

    public function first(string $name, string|\Stringable|null $default = null): string|\Stringable|null
    {
        $headers = $this->all($name);

        foreach ($headers as $header) {
            return $header;
        }

        return $default;
    }

    public function all(string $name): array
    {
        $normalized = HeaderNormalizer::tryNormalizeName($name);

        if ($normalized === null) {
            return [];
        }

        return $this->lines[$normalized] ?? [];
    }

    public function has(string $name): bool
    {
        $normalized = HeaderNormalizer::tryNormalizeName($name);

        return $normalized !== null
            && \array_key_exists($normalized, $this->lines);
    }

    /**
     * @return \Generator<non-empty-lowercase-string, string|\Stringable>
     */
    public function getIterator(): \Generator
    {
        foreach ($this->lines as $name => $values) {
            $name = (string) $name;

            foreach ($values as $value) {
                yield $name => $value;
            }
        }
    }

    public function toArray(): array
    {
        $result = [];

        foreach ($this->lines as $name => $values) {
            $result[$name] = \array_map(\strval(...), $values);
        }

        return $result;
    }

    public function count(): int
    {
        $count = 0;

        foreach ($this->lines as $values) {
            $count += \count($values);
        }

        return $count;
    }
}
