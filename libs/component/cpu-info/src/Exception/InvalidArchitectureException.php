<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Exception;

final class InvalidArchitectureException extends CpuInfoException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('CPU architecture name cannot be empty');
    }

    public static function becauseNameIsBuiltIn(string $name): self
    {
        $message = 'CPU architecture "%s" is predefined, use the Architecture::of() to get it';

        return new self(\sprintf($message, $name));
    }
}
