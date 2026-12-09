<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Stub;

use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Another implementation of the {@see QueryInterface}, which iterates
 * over the given name-value pairs as is, including the array values
 * allowed by the contract (e.g. a nested map).
 *
 * Only the iteration is implemented, since the printers use it only.
 *
 * @template-implements \IteratorAggregate<string, string|array<array-key, mixed>|null>
 */
final readonly class QueryStub implements QueryInterface, \IteratorAggregate
{
    /**
     * @param list<array{string, string|array<array-key, mixed>|null}> $pairs
     */
    public function __construct(
        private array $pairs,
    ) {}

    public function getIterator(): \Traversable
    {
        foreach ($this->pairs as [$name, $value]) {
            yield $name => $value;
        }
    }

    public function has(string $name): bool
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function get(string $name, ?string $default = null): ?string
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function getAsInt(string $name, ?int $default = null): ?int
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function getAsBool(string $name, ?bool $default = null): ?bool
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function getAsArray(string $name, array $default = []): array
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function toArray(): array
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function count(): int
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function offsetExists(mixed $offset): bool
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function offsetGet(mixed $offset): mixed
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function equals(mixed $other): bool
    {
        return $other === $this;
    }

    public function toString(): string
    {
        throw new \BadMethodCallException(__METHOD__ . ' is not implemented');
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
