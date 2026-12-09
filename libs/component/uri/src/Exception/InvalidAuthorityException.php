<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the authority is invalid.
 */
final class InvalidAuthorityException extends InvalidUriComponentException
{
    public static function becausePortIsOutOfRange(int $port): self
    {
        return new self(\sprintf('A port must be in the range 0..65535, but %d given', $port));
    }

    public static function becauseUserInfoHasNoCredentials(): self
    {
        return new self('A user info without both a username and a password must be omitted (null)');
    }
}
