<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory;

use Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface;
use Boson\Contracts\Uri\UriInterface;

/**
 * Provides an interface to create {@see UriInterface} instances.
 */
interface UriFactoryInterface
{
    /**
     * Creates a new {@see UriInterface} instance from passed
     * {@see string} or {@see \Stringable} argument.
     *
     * The argument may contain both a URI (with a scheme) and
     * a relative reference (without a scheme).
     *
     * ```
     * $uri = $factory->createUriFromString('http://example.com/path');
     *
     * $uri = $factory->createUriFromString('about:blank');
     *
     * $uri = $factory->createUriFromString('/path?key=value#fragment');
     * ```
     *
     * Since any {@see \Stringable} object is allowed, the method makes it
     * possible to convert any third-party URI implementation. For example,
     * [PSR-7 URI](https://www.php-fig.org/psr/psr-7/#35-psrhttpmessageuriinterface).
     *
     * ```
     * $fromPsr7 = $factory->createUriFromString($psr7Request->getUri());
     *
     * $fromLeagueUri = $factory->createUriFromString($leagueUri);
     * ```
     *
     * @throws InvalidUriExceptionInterface in case of invalid URI is passed
     */
    public function createUriFromString(\Stringable|string $uri): UriInterface;
}
