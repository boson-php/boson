<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the scheme name is invalid or unknown.
 */
final class InvalidSchemeException extends InvalidUriComponentException
{
    public static function becauseNameIsEmpty(): self
    {
        return new self('A scheme name cannot be empty');
    }

    public static function becauseNameIsInvalid(string $name): self
    {
        return new self(\sprintf(
            'A scheme name must start with a letter followed by letters, digits, "+", "." or "-", but "%s" given',
            $name,
        ));
    }

    public static function becauseNameIsUnknown(string $name): self
    {
        return new self(\sprintf('"%s" is not a built-in scheme', $name));
    }

    public static function becauseNameIsBuiltIn(string $name): self
    {
        return new self(\sprintf(
            'The "%s" scheme is a built-in one, use Scheme::from() or the Scheme constants instead',
            $name,
        ));
    }
}
