<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the query parameters are invalid.
 */
final class InvalidQueryException extends InvalidUriComponentException
{
    public static function becauseValueIsInvalid(string $name, mixed $value): self
    {
        return new self(\sprintf(
            'A value of the "%s" query parameter must be a string, an array or null, but %s given',
            $name,
            \get_debug_type($value),
        ));
    }
}
