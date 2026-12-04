<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory\Component;

use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Provides an interface to create {@see PathInterface} instances.
 */
interface UriPathFactoryInterface
{
    /**
     * Creates a new {@see PathInterface} instance from passed
     * {@see string} or {@see \Stringable} argument.
     *
     * The argument is a string representation of the path, i.e. the same
     * (encoded) value that the {@see PathInterface::toString()} returns.
     *
     * ```
     * $path = $factory->createPathFromString('/hello%20world/');
     *
     * assert($path->isAbsolute === true);
     * assert($path->at(0) === 'hello world');
     * assert($path->at(1) === '');
     * ```
     *
     * @throws InvalidUriComponentExceptionInterface in case of invalid path
     *         argument is passed
     */
    public function createPathFromString(\Stringable|string $path): PathInterface;
}
