<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * @template-implements \IteratorAggregate<string, string|null|array<array-key, mixed>>
 */
final class Query implements QueryInterface, \IteratorAggregate
{
    public function __construct(
        /**
         * The list of (decoded) query parameters.
         *
         * @var array<array-key, string|null|array<array-key, string|null|array<array-key, mixed>>>
         */
        private readonly array $parameters = [],
    ) {}

    /**
     * Returns a query instance from another one.
     *
     * @api
     */
    public static function from(QueryInterface $query): self
    {
        if ($query instanceof self) {
            return $query;
        }

        return new self($query->toArray());
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->parameters);
    }

    public function get(string $name, ?string $default = null): ?string
    {
        if (!\array_key_exists($name, $this->parameters)) {
            return $default;
        }

        $value = $this->parameters[$name];

        return \is_array($value) ? $default : $value;
    }

    public function getAsInt(string $name, ?int $default = null): ?int
    {
        $result = \filter_var($this->get($name), \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE);

        return $result ?? $default;
    }

    public function getAsBool(string $name, ?bool $default = null): ?bool
    {
        $value = $this->get($name);

        // Note: "filter_var(null, ...)" returns "false" instead of the
        // failure value, so the missing value is handled separately.
        if ($value === null) {
            return $default;
        }

        return \filter_var($value, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public function getAsArray(string $name, array $default = []): array
    {
        $value = $this->parameters[$name] ?? null;

        return \is_array($value) ? $value : $default;
    }

    public function toArray(): array
    {
        return $this->parameters;
    }

    public function offsetExists(mixed $offset): bool
    {
        return \array_key_exists($offset, $this->parameters);
    }

    public function offsetGet(mixed $offset): string|array|null
    {
        return $this->parameters[$offset] ?? null;
    }

    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new \BadMethodCallException('Cannot modify value of immutable query ' . self::class);
    }

    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetUnset(mixed $offset): never
    {
        throw new \BadMethodCallException('Cannot remove value of immutable query ' . self::class);
    }

    public function getIterator(): \Traversable
    {
        foreach ($this->parameters as $name => $value) {
            // PHP casts integer-like array keys to int, so the
            // name is cast back to a string, as the contract requires
            yield (string) $name => $value;
        }
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return \count($this->parameters);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof QueryInterface
                && $other->toArray() === $this->parameters);
    }

    public function toString(): string
    {
        $result = [];

        foreach ($this->parameters as $name => $value) {
            foreach (self::encodeParameter((string) $name, $value) as $pair) {
                $result[] = $pair;
            }
        }

        return \implode('&', $result);
    }

    /**
     * Encodes a parameter into a list of "name=value" pairs.
     *
     * Unlike the {@see \http_build_query()}, a parameter without a value
     * (including a nested one) is kept as a "name" pair, and an empty
     * array does not produce an empty pair.
     *
     * @return iterable<array-key, string>
     */
    private static function encodeParameter(string $name, mixed $value): iterable
    {
        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                yield from self::encodeParameter($name . '[' . $key . ']', $item);
            }

            return;
        }

        if ($value === null) {
            yield \rawurlencode($name);

            return;
        }

        yield \rawurlencode($name) . '=' . \rawurlencode(\is_string($value) ? $value : '');
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
