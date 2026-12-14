<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Exception;

final class InvalidFamilyException extends OsInfoException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('OS family name cannot be empty');
    }

    public static function becauseNameIsBuiltIn(string $name): self
    {
        $message = 'OS family "%s" is predefined, use the Family::of() to get it';

        return new self(\sprintf($message, $name));
    }
}
