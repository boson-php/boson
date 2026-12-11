<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * @phpstan-require-implements FamilyInterface
 */
trait FamilyImpl
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        public readonly string $name,
        public readonly ?FamilyInterface $parent = null,
    ) {}

    public function is(FamilyInterface $family): bool
    {
        if ($this->equals($family)) {
            return true;
        }

        // The custom family with the name of the built-in
        // one (like "Linux") has the parent of the built-in one
        $parent = $this->parent ?? Family::tryFrom($this->name)?->parent;

        return $parent?->is($family) === true;
    }

    /**
     * The name is case-insensitive like in the {@see Family::tryFrom()}.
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
