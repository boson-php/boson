<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory;

use Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;

/**
 * Provides an interface to create {@see UrlInterface} instances.
 */
interface UrlFactoryInterface
{
    /**
     * Creates a new {@see UrlInterface} instance from passed
     * {@see string} or {@see \Stringable} argument.
     *
     * Unlike the {@see UriFactoryInterface::createUriFromString()}, the
     * result ALWAYS contains a scheme: A relative reference is not a URL.
     *
     * ```
     * $url = $factory->createUrlFromString('http://example.com/path');
     *
     * $url = $factory->createUrlFromString('about:blank');
     * ```
     *
     * In case of the first argument is a relative reference, it is resolved
     * relative to the URL passed as the second (`$base`) argument.
     *
     * ```
     * $url = $factory->createUrlFromString('/path', 'http://example.com');
     *
     * echo $url; // "http://example.com/path"
     * ```
     *
     * The `$base` argument is ignored in case of the first argument
     * already contains a scheme.
     *
     * ```
     * $url = $factory->createUrlFromString('about:blank', 'http://example.com');
     *
     * echo $url; // "about:blank"
     * ```
     *
     * Since any {@see \Stringable} object is allowed, the method makes it
     * possible to convert (or to resolve) any URI implementation,
     * including the {@see UriInterface} one.
     *
     * ```
     * $fromUri = $factory->createUrlFromString($uri, $baseUrl);
     *
     * $fromPsr7 = $factory->createUrlFromString($psr7Request->getUri());
     * ```
     *
     * @throws InvalidUriExceptionInterface in case of invalid URL is passed,
     *         a relative reference is passed without the `$base` argument
     *         or the `$base` argument is not a valid URL
     */
    public function createUrlFromString(
        \Stringable|string $url,
        \Stringable|string|null $base = null,
    ): UrlInterface;
}
