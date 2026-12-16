<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\InstructionSet;

use Boson\Component\CpuInfo\InstructionSetInterface;

final readonly class BuiltinInstructionSet implements InstructionSetInterface
{
    use InstructionSetImpl;

    /**
     * @param non-empty-string $name
     *
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\CpuInfo\InstructionSet
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }
}
