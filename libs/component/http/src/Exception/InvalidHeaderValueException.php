<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

/**
 * The text of the exception does not contain the header value,
 * since it may be a secret (like the "Authorization" header).
 */
final class InvalidHeaderValueException extends InvalidHeadersException
{
    public static function becauseHeaderValueIsInvalid(string $name): self
    {
        $message = 'The value of the "%s" header contains the characters prohibited by RFC 9110';

        return new self(\sprintf($message, $name));
    }

    public static function becauseHeaderValueIsNotString(string $name, mixed $value): self
    {
        $message = 'The value of the "%s" header must be a string, a stringable object or an integer, but %s given';

        return new self(\sprintf($message, $name, \get_debug_type($value)));
    }

    public static function becauseHeaderValueIsEmpty(string $name): self
    {
        return new self(\sprintf('The value of the "%s" header cannot be empty', $name));
    }
}
