<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Standard;

use Boson\Component\OsInfo\StandardInterface;

/**
 * @phpstan-require-implements StandardInterface
 */
trait StandardImpl
{
    /**
     * @var non-empty-string
     */
    public readonly string $name;

    public readonly ?StandardInterface $parent;

    public function is(StandardInterface $standard): bool
    {
        return $this->equals($standard)
            || $this->parent?->is($standard) === true;
    }

    /**
     * The name is case-insensitive.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof StandardInterface
                && \strcasecmp($other->name, $this->name) === 0);
    }

    public function toString(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function __debugInfo(): array
    {
        return [
            'name' => $this->name,
            'parent' => $this->parent,
        ];
    }
}
