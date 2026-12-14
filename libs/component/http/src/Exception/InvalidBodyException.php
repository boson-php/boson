<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidBodyException extends InvalidComponentArgumentException
{
    public static function becauseBodyIsNotList(): self
    {
        return new self('Body passed as an array must be a list of the string chunks, but a map given');
    }
}
