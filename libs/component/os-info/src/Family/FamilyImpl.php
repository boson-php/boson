<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * @phpstan-require-implements FamilyInterface
 */
trait FamilyImpl
{
    /**
     * @var non-empty-string
     */
    public readonly string $name;

    public readonly ?FamilyInterface $parent;

    public function is(FamilyInterface $family): bool
    {
        return $this->equals($family)
            || $this->parent?->is($family) === true;
    }

    /**
     * The name is case-insensitive.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof FamilyInterface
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
