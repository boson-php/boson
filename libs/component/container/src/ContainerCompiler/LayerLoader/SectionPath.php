<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

/**
 * Different spellings of the same path.
 *
 * Symfony generates identifiers of anonymous services from the path of
 * the file, so the services of its different parts would replace each other.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class SectionPath
{
    /**
     * The part of the path that changes its spelling, but not its meaning.
     */
    private const string PADDING = '/.';

    /**
     * @param int<0, max> $position
     */
    public static function create(string $path, int $position): string
    {
        if ($position === 0) {
            return $path;
        }

        return \dirname($path) . \str_repeat(self::PADDING, $position) . '/' . \basename($path);
    }

    /**
     * Returns the original spelling of the directory.
     */
    public static function normalizeDirectory(string $directory): string
    {
        // Symfony detects circular imports by the spelling of the path
        while (\str_ends_with($directory, self::PADDING)) {
            $directory = \substr($directory, 0, -\strlen(self::PADDING));
        }

        return $directory;
    }
}
