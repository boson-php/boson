<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;
use Boson\Contracts\Uri\Exception\UriExceptionInterface;

/**
 * Occurs in case of the URI components violate the structural rules
 * of the URI, i.e. the combination of the values is impossible.
 *
 * Note: The characters of the values are NOT validated: It is
 *       a responsibility of the code that creates the components.
 */
final class InvalidUriComponentException extends \InvalidArgumentException implements
    UriExceptionInterface,
    InvalidArgumentExceptionInterface
{
    public static function becauseAbsolutePathHasNoSegments(): self
    {
        return new self('An absolute path must contain at least one segment, use [\'\'] for the root path');
    }

    public static function becauseRootlessPathStartsWithEmptySegment(): self
    {
        return new self('The first segment of a rootless path cannot be empty');
    }

    public static function becausePortIsOutOfRange(int $port): self
    {
        return new self(\sprintf('A port must be in the range 0..65535, but %d given', $port));
    }

    public static function becausePasswordIsEmpty(): self
    {
        return new self('A password cannot be empty, use null for a missing password');
    }

    public static function becauseUserInfoHasNoCredentials(): self
    {
        return new self('A user info without both a username and a password must be omitted (null)');
    }

    public static function becauseSchemeIsEmpty(): self
    {
        return new self('A scheme name cannot be empty');
    }

    public static function becauseSchemeIsBuiltIn(string $name): self
    {
        return new self(\sprintf(
            'The "%s" scheme is a built-in one, use Scheme::from() or the Scheme constants instead',
            $name,
        ));
    }

    public static function becausePathIsNotAbsolute(string $path): self
    {
        return new self(\sprintf(
            'The path of a URI with an authority must be empty or absolute, but "%s" given',
            $path,
        ));
    }

    public static function becausePathLooksLikeAuthority(string $path): self
    {
        return new self(\sprintf(
            'The path of a URI without an authority cannot start with "//", but "%s" given',
            $path,
        ));
    }
}
