<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidProtocolException extends InvalidComponentArgumentException
{
    public static function becauseProtocolNameIsEmpty(): self
    {
        return new self('Protocol name cannot be empty');
    }

    public static function becauseProtocolNameIsInvalid(string $name): self
    {
        $message = 'Protocol name must be a token according to RFC 9110, but "%s" given';

        return new self(\sprintf($message, self::escape($name)));
    }

    public static function becauseProtocolVersionIsEmpty(): self
    {
        return new self('Protocol version cannot be empty');
    }

    public static function becauseProtocolVersionIsInvalid(string $version): self
    {
        $message = 'Protocol version must be a token according to RFC 9110, but "%s" given';

        return new self(\sprintf($message, self::escape($version)));
    }
}
