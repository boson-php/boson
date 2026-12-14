<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Exception;

final class InvalidStandardException extends OsInfoException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('OS standard name cannot be empty');
    }

    public static function becauseNameIsBuiltIn(string $name): self
    {
        $message = 'OS standard "%s" is predefined, use the Standard::of() to get it';

        return new self(\sprintf($message, $name));
    }
}
