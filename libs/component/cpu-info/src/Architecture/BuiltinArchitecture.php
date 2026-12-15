<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Architecture
 */
final readonly class BuiltinArchitecture implements ArchitectureInterface
{
    use ArchitectureImpl;

    /**
     * @param non-empty-string $name
     */
    public function __construct(string $name, ?ArchitectureInterface $parent = null)
    {
        $this->name = $name;
        $this->parent = $parent;
    }
}
