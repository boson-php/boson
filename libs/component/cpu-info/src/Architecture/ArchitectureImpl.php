<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * @phpstan-require-implements ArchitectureInterface
 */
trait ArchitectureImpl
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        public readonly string $name,
        public readonly ?ArchitectureInterface $parent = null,
    ) {}

    public function is(ArchitectureInterface $architecture): bool
    {
        if ($this->equals($architecture)) {
            return true;
        }

        // The custom architecture with the name of the built-in
        // one (like "amd64") has the parent of the built-in one
        $parent = $this->parent ?? Architecture::tryFrom($this->name)?->parent;

        return $parent?->is($architecture) === true;
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof ArchitectureInterface
                && $other->name === $this->name);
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
