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
 * @phpstan-type HeaderValuesType string|int|iterable<mixed, string|int>
 * @phpstan-type HeadersListType iterable<array-key, HeaderValuesType>
 *
 * @template-implements \IteratorAggregate<non-empty-lowercase-string, string>
 */
final readonly class HeadersMap implements HeadersInterface, \IteratorAggregate
{
    /**
     * @var array<int|non-empty-lowercase-string, non-empty-list<string>>
     */
    private array $lines;

    /**
     * @param HeadersListType $headers
     *
     * @throws InvalidHeadersException in case of the headers are invalid
     */
    public function __construct(iterable $headers = [])
    {
        $this->lines = HeaderNormalizer::normalizeLines($headers);
    }

    /**
     * Returns the given headers as is, or creates them
     * from the headers list.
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
    public function withHeader(string $name, string|int|iterable $values): self
    {
        $normalized = HeaderNormalizer::normalizeName($name);
        $values = HeaderNormalizer::normalizeValues($normalized, $values);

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
    public function withAddedHeader(string $name, string|int $value): self
    {
        $normalized = HeaderNormalizer::normalizeName($name);

        $lines = $this->lines;
        $lines[$normalized][] = HeaderNormalizer::normalizeValue($normalized, $value);

        return clone($this, ['lines' => $lines]);
    }

    /**
     * Returns a copy without the header.
     *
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

    public function first(string $name, ?string $default = null): ?string
    {
        return $this->all($name)[0] ?? $default;
    }

    public function all(string $name): array
    {
        return $this->lines[HeaderNormalizer::normalizeName($name)] ?? [];
    }

    public function has(string $name): bool
    {
        $normalized = HeaderNormalizer::tryNormalizeName($name);

        return $normalized !== null
            && \array_key_exists($normalized, $this->lines);
    }

    public function contains(string $name, string $value): bool
    {
        $normalized = HeaderNormalizer::tryNormalizeName($name);

        if ($normalized === null) {
            return false;
        }

        return \in_array($value, $this->lines[$normalized] ?? [], true);
    }

    /**
     * @return \Generator<non-empty-lowercase-string, string>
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
        return $this->lines;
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
