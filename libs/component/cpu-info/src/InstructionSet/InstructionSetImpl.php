<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\InstructionSet;

use Boson\Component\CpuInfo\InstructionSetInterface;

/**
 * @phpstan-require-implements InstructionSetInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
trait InstructionSetImpl
{
    /**
     * @var non-empty-string
     */
    public readonly string $name;

    /**
     * The name is case-insensitive.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof InstructionSetInterface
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
     * @return array{name: non-empty-string}
     */
    public function __debugInfo(): array
    {
        return [
            'name' => $this->name,
        ];
    }
}
