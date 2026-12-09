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
        $type = \get_debug_type($value);

        // An array is invalid only in case of it is not a list of values
        if (\is_array($value)) {
            $type = 'array with keys or nested arrays';
        }

        return new self(\sprintf(
            'A value of the "%s" query parameter must be a string, null or a list of them, but %s given',
            $name,
            $type,
        ));
    }

    public static function becauseNameIsInvalid(mixed $name): self
    {
        return new self(\sprintf(
            'A query parameter name must be a string or an int, but %s given',
            \get_debug_type($name),
        ));
    }

    public static function becauseParameterIsEmpty(): self
    {
        return new self('A query parameter without a name must have a value (an empty string, not null)');
    }

    public static function becauseValueCannotBePrinted(string $name): self
    {
        return new self(\sprintf(
            'A value of the "%s" query parameter cannot be expressed by the notation of the printer',
            $name,
        ));
    }
}
