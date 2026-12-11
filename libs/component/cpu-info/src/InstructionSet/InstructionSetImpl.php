<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\InstructionSet;

use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;

/**
 * @phpstan-require-implements InstructionSetInterface
 */
trait InstructionSetImpl
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        public readonly string $name,
    ) {}

    /**
     * The aliases of the built-in instruction set (like "pni" of the
     * "sse3") are equal, and the name is case-insensitive like in the
     * {@see InstructionSet::tryFrom()}.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof InstructionSetInterface
                && \strcasecmp(self::canonical($other->name), self::canonical($this->name)) === 0);
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string
     */
    private static function canonical(string $name): string
    {
        return InstructionSet::tryFrom($name)->name ?? $name;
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
        ];
    }
}
