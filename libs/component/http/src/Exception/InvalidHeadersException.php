<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

class InvalidHeadersException extends InvalidComponentArgumentException
{
    public static function becauseHeadersAreList(): self
    {
        return new self('Headers must be a map of the header names to their values, but a list given');
    }
}
