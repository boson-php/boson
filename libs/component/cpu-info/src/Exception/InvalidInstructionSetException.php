<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Exception;

final class InvalidInstructionSetException extends CpuInfoException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('CPU instruction set name cannot be empty');
    }
}
