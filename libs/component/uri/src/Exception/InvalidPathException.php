<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

/**
 * Occurs in case of the path segments are invalid.
 */
final class InvalidPathException extends InvalidUriComponentException
{
    public static function becauseAbsolutePathHasNoSegments(): self
    {
        return new self('An absolute path must contain at least one segment, use [\'\'] for the root path');
    }

    public static function becauseSegmentsAreNotList(): self
    {
        return new self('The path segments must be a list (an array with sequential integer keys starting from 0)');
    }

    public static function becauseSegmentIsNotString(int $index, mixed $segment): self
    {
        return new self(\sprintf(
            'A path segment must be a string, but %s given at index %d',
            \get_debug_type($segment),
            $index,
        ));
    }

    public static function becauseRootlessPathStartsWithEmptySegment(): self
    {
        return new self('The first segment of a rootless path cannot be empty');
    }
}
