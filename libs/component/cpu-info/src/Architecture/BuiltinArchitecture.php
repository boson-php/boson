<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture;

use Boson\Component\CpuInfo\ArchitectureInterface;

final readonly class BuiltinArchitecture implements ArchitectureInterface
{
    use ArchitectureImpl;

    /**
     * @param non-empty-string $name
     *
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\CpuInfo\Architecture
     */
    public function __construct(string $name, ?ArchitectureInterface $parent = null)
    {
        $this->name = $name;
        $this->parent = $parent;
    }
}
