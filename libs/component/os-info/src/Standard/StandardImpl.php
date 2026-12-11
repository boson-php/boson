<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Standard;

use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\StandardInterface;

/**
 * @phpstan-require-implements StandardInterface
 */
trait StandardImpl
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        public readonly string $name,
        public readonly ?StandardInterface $parent = null,
    ) {}

    public function is(StandardInterface $standard): bool
    {
        if ($this->equals($standard)) {
            return true;
        }

        // The custom standard with the name of the built-in
        // one (like "POSIX") has the parent of the built-in one
        $parent = $this->parent ?? Standard::tryFrom($this->name)?->parent;

        return $parent?->is($standard) === true;
    }

    /**
     * The name is case-insensitive like in the {@see Standard::tryFrom()}.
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
