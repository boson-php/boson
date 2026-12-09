<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the components cannot be combined into a URI.
 */
final class IncompatibleUriComponentsException extends InvalidUriComponentException
{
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
