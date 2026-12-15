<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory;

use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\Authority\Rfc3986AuthorityPrinter;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo\Rfc3986UserInfoPrinter;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Factory\Component\Path\Rfc3986PathFactory;
use Boson\Component\Uri\Factory\Component\Query\FormUrlEncodedQueryFactory;
use Boson\Component\Uri\Factory\Exception\InvalidUriException;
use Boson\Component\Uri\Factory\Internal\UriFactoryBase;
use Boson\Component\Uri\Rfc3986UriPrinter;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;
use Boson\Contracts\Uri\Factory\UrlFactoryInterface;
use Uri\WhatWg\Url as WhatWgUrl;

/**
 * Creates the URL according to the WHATWG URL Standard,
 * like a browser does.
 *
 * ```
 * $factory = new WhatWgUrlFactory();
 *
 * echo $factory->createUrlFromString('HTTPS://Example.com:443/a/../b');  // "https://example.com/b"
 * echo $factory->createUrlFromString('../c', 'https://example.com/a/b'); // "https://example.com/c"
 * ```
 *
 * Note: The URL is normalized (like the case of the host or the default
 *       port), and the "+" of the query is a space.
 *
 * @link https://url.spec.whatwg.org/
 *
 * @api
 */
final readonly class WhatWgUrlFactory extends UriFactoryBase implements UrlFactoryInterface
{
    public function __construct(
        UriPathFactoryInterface $paths = new Rfc3986PathFactory(),
        UriQueryFactoryInterface $queries = new FormUrlEncodedQueryFactory(),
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
     * @throws InvalidUriException in case of the string is not a valid URL,
     *         a relative reference cannot be resolved by the base URL,
     *         or the components are not supported
     * @throws InvalidUriComponentExceptionInterface in case of the path
     *         or the query factory rejects the component
     */
    public function createUrlFromString(
        \Stringable|string $url,
        \Stringable|string|null $base = null,
    ): Url {
        $url = (string) $url;

        // The base is used to resolve a relative reference only, so it is
        // NOT parsed (and validated) in case of the URL is parsed without it
        $parsed = WhatWgUrl::parse($url, null, $errors);

        if ($parsed === null && $base !== null) {
            $parsed = WhatWgUrl::parse($url, self::parseBase($base), $errors);
        }

        if ($parsed === null) {
            throw InvalidUriException::becauseUrlIsInvalid($errors);
        }

        try {
            return new Url(
                scheme: Scheme::of($parsed->getScheme()),
                authority: $this->createAuthority(
                    host: $parsed->getAsciiHost(),
                    port: $parsed->getPort(),
                    username: $parsed->getUsername(),
                    password: $parsed->getPassword(),
                ),
                path: $this->paths->createPathFromString($parsed->getPath()),
                query: $this->createQuery($parsed->getQuery()),
                fragment: self::createFragment($parsed->getFragment()),
                printer: $this->printer,
            );
        } catch (InvalidArgumentExceptionInterface $e) {
            throw InvalidUriException::becauseComponentsAreUnsupported($e);
        }
    }

    /**
     * @throws InvalidUriException in case of the base URL is not valid
     */
    private static function parseBase(\Stringable|string $base): WhatWgUrl
    {
        return WhatWgUrl::parse((string) $base, null, $errors)
            ?? throw InvalidUriException::becauseBaseUrlIsInvalid($errors);
    }
}
