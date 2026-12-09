<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the user info is invalid.
 */
final class InvalidUserInfoException extends InvalidUriComponentException
{
    public static function becausePasswordIsEmpty(): self
    {
        return new self('A password cannot be empty, use null for a missing password');
    }
}
