<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidHeaderNameException extends InvalidHeadersException
{
    public static function becauseHeaderNameIsInvalid(string $name): self
    {
        $message = 'Header name must be a token according to RFC 9110, but "%s" given';

        return new self(\sprintf($message, self::escape($name)));
    }

    public static function becauseHeaderNameIsEmpty(): self
    {
        return new self('Header name cannot be empty');
    }

    public static function becauseHeaderNameIsNotString(mixed $name): self
    {
        $message = 'Header name must be a string, but %s given';

        return new self(\sprintf($message, \get_debug_type($name)));
    }
}
