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

    /**
     * The aliases of the built-in architecture (like "x86_64" of the
     * "amd64") are equal, and the name is case-insensitive like in the
     * {@see Architecture::tryFrom()}.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof ArchitectureInterface
                && \strcasecmp(self::canonical($other->name), self::canonical($this->name)) === 0);
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string
     */
    private static function canonical(string $name): string
    {
        return Architecture::tryFrom($name)->name ?? $name;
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
