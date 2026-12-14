<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidMethodException extends InvalidComponentArgumentException
{
    public static function becauseMethodIsEmpty(): self
    {
        return new self('HTTP method name cannot be empty');
    }

    public static function becauseMethodIsInvalid(string $method): self
    {
        $message = 'HTTP method name must be a token according to RFC 9110, but "%s" given';

        return new self(\sprintf($message, self::escape($method)));
    }

    public static function becauseMethodIsBuiltIn(string $method): self
    {
        $message = 'HTTP method "%s" is predefined, use the Method::of() to get it';

        return new self(\sprintf($message, \strtoupper($method)));
    }
}
