<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Exception;

class InternalErrorException extends CpuInfoException
{
    public static function becauseNativeValueIsNotInteger(string $name, mixed $value): self
    {
        return new self(\sprintf(
            'The native value of %s must be an integer, %s given',
            $name,
            \get_debug_type($value),
        ));
    }
}
