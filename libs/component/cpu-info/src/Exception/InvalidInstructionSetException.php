<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Exception;

final class InvalidInstructionSetException extends CpuInfoException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('CPU instruction set name cannot be empty');
    }

    public static function becauseNameIsBuiltIn(string $name): self
    {
        $message = 'CPU instruction set "%s" is predefined, use the InstructionSet::of() to get it';

        return new self(\sprintf($message, $name));
    }
}
