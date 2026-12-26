<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * @phpstan-require-implements ArchitectureInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
trait ArchitectureImpl
{
    /**
     * @var non-empty-string
     */
    public readonly string $name;

    public readonly ?ArchitectureInterface $parent;

    public function is(ArchitectureInterface $arch): bool
    {
        return $this->equals($arch)
            || $this->parent?->is($arch) === true;
    }

    /**
     * The name is case-insensitive.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof ArchitectureInterface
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

    /**
     * @return array{name: non-empty-string, parent: ArchitectureInterface|null}
     */
    public function __debugInfo(): array
    {
        return [
            'name' => $this->name,
            'parent' => $this->parent,
        ];
    }
}
