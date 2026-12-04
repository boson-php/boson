<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory\Component;

use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Provides an interface to create {@see SchemeInterface} instances.
 */
interface UriSchemeFactoryInterface
{
    /**
     * Creates a new {@see SchemeInterface} instance from passed
     * non-empty {@see string} or {@see \Stringable} argument.
     *
     * The argument is a string representation of the scheme, i.e. the same
     * value that the {@see SchemeInterface::toString()} returns. It does
     * NOT include the trailing colon (":") delimiter.
     *
     * ```
     * $scheme = $factory->createSchemeFromString('HTTPS');
     *
     * assert($scheme->name === 'https');
     * ```
     *
     * @param \Stringable|non-empty-string $scheme
     *
     * @throws InvalidUriComponentExceptionInterface in case of invalid scheme
     *         argument is passed
     */
    public function createSchemeFromString(\Stringable|string $scheme): SchemeInterface;
}
