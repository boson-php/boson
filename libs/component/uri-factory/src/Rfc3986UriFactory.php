<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory;

use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\Authority\Rfc3986AuthorityPrinter;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo\Rfc3986UserInfoPrinter;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Factory\Component\Path\Rfc3986PathFactory;
use Boson\Component\Uri\Factory\Component\Query\Rfc3986QueryFactory;
use Boson\Component\Uri\Factory\Exception\InvalidUriException;
use Boson\Component\Uri\Factory\Internal\UriFactoryBase;
use Boson\Component\Uri\Rfc3986UriPrinter;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;
use Boson\Contracts\Uri\Factory\UriFactoryInterface;
use Boson\Contracts\Uri\Factory\UrlFactoryInterface;
use Uri\Rfc3986\Uri as Rfc3986Uri;

/**
 * Creates the URI (a URI reference) and the URL according to the RFC 3986.
 *
 * ```
 * $factory = new Rfc3986UriFactory();
 *
 * echo $factory->createUriFromString('/path?key=value#top');             // "/path?key=value#top"
 * echo $factory->createUrlFromString('../c', 'https://example.com/a/b'); // "https://example.com/c"
 * ```
 *
 * Note: The URI is NOT normalized, and the characters not allowed
 *       by the RFC 3986 must be percent-encoded.
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986
 *
 * @api
 */
final readonly class Rfc3986UriFactory extends UriFactoryBase implements
    UriFactoryInterface,
    UrlFactoryInterface
{
    public function __construct(
        UriPathFactoryInterface $paths = new Rfc3986PathFactory(),
        UriQueryFactoryInterface $queries = new Rfc3986QueryFactory(),
        UriPrinterInterface $printer = new Rfc3986UriPrinter(),
        AuthorityPrinterInterface $authorityPrinter = new Rfc3986AuthorityPrinter(),
        UserInfoPrinterInterface $userInfoPrinter = new Rfc3986UserInfoPrinter(),
    ) {
        parent::__construct(
            paths: $paths,
            queries: $queries,
            printer: $printer,
            authorityPrinter: $authorityPrinter,
            userInfoPrinter: $userInfoPrinter,
        );
    }

    /**
     * @throws InvalidUriException in case of the string is not a valid
     *         URI reference, or its components are not supported
     * @throws InvalidUriComponentExceptionInterface in case of the path
     *         or the query factory rejects the component
     */
    public function createUriFromString(\Stringable|string $uri): Uri
    {
        $parsed = Rfc3986Uri::parse((string) $uri)
            ?? throw InvalidUriException::becauseUriIsInvalid();

        try {
            $scheme = $parsed->getRawScheme();

            if ($scheme !== null) {
                $scheme = Scheme::of($scheme);
            }

            return new Uri(
                scheme: $scheme,
                authority: $this->createAuthority(
                    host: $parsed->getRawHost(),
                    port: $parsed->getPort(),
                    username: $parsed->getRawUsername(),
                    password: $parsed->getRawPassword(),
                ),
                path: $this->paths->createPathFromString($parsed->getRawPath()),
                query: $this->createQuery($parsed->getRawQuery()),
                fragment: self::createFragment($parsed->getRawFragment()),
                printer: $this->printer,
            );
        } catch (InvalidArgumentExceptionInterface $e) {
            throw InvalidUriException::becauseComponentsAreUnsupported($e);
        }
    }

    /**
     * @throws InvalidUriException in case of the string is not a valid
     *         URI reference, a relative reference cannot be resolved
     *         by the base URL, or the components are not supported
     * @throws InvalidUriComponentExceptionInterface in case of the path
     *         or the query factory rejects the component
     */
    public function createUrlFromString(
        \Stringable|string $url,
        \Stringable|string|null $base = null,
    ): Url {
        $url = (string) $url;

        $parsed = Rfc3986Uri::parse($url)
            ?? throw InvalidUriException::becauseUrlIsInvalid();

        // The base is used to resolve a relative reference only, so it is
        // NOT parsed (and validated) in case of the URL contains a scheme
        if ($parsed->getRawScheme() === null && $base !== null) {
            $parsed = Rfc3986Uri::parse($url, self::parseBase($base))
                ?? throw InvalidUriException::becauseUrlIsInvalid();
        }

        $scheme = $parsed->getRawScheme()
            ?? throw InvalidUriException::becauseUrlIsRelative();

        try {
            return new Url(
                scheme: Scheme::of($scheme),
                authority: $this->createAuthority(
                    host: $parsed->getRawHost(),
                    port: $parsed->getPort(),
                    username: $parsed->getRawUsername(),
                    password: $parsed->getRawPassword(),
                ),
                path: $this->paths->createPathFromString($parsed->getRawPath()),
                query: $this->createQuery($parsed->getRawQuery()),
                fragment: self::createFragment($parsed->getRawFragment()),
                printer: $this->printer,
            );
        } catch (InvalidArgumentExceptionInterface $e) {
            throw InvalidUriException::becauseComponentsAreUnsupported($e);
        }
    }

    /**
     * @throws InvalidUriException in case of the base URL is not a valid
     *         URI or does not contain a scheme
     */
    private static function parseBase(\Stringable|string $base): Rfc3986Uri
    {
        $parsed = Rfc3986Uri::parse((string) $base);

        // The parser does not resolve a reference relative to the
        // relative base, but silently fails instead
        if ($parsed?->getRawScheme() === null) {
            throw InvalidUriException::becauseBaseUrlIsInvalid();
        }

        return $parsed;
    }
}
