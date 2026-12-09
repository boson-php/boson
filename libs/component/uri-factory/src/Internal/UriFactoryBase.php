<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Internal;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Exception\InvalidAuthorityException;
use Boson\Component\Uri\Factory\Rfc3986UriFactory;
use Boson\Component\Uri\Factory\WhatWgUrlFactory;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Shared implementation of the {@see Rfc3986UriFactory} and the
 * {@see WhatWgUrlFactory}: Keeps the component factories and the printers,
 * and creates the authority from the (encoded) parts returned by the
 * native parser.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri\Factory
 *
 * @phpstan-sealed Rfc3986UriFactory|WhatWgUrlFactory
 */
abstract readonly class UriFactoryBase
{
    public function __construct(
        /**
         * Parses the path of the URI.
         */
        protected UriPathFactoryInterface $paths,
        /**
         * Parses the query of the URI.
         */
        private UriQueryFactoryInterface $queries,
        /**
         * The printer of the created URIs.
         */
        protected UriPrinterInterface $printer,
        /**
         * The printer of the created authorities.
         */
        private AuthorityPrinterInterface $authorityPrinter,
        /**
         * The printer of the created user infos.
         */
        private UserInfoPrinterInterface $userInfoPrinter,
    ) {}

    /**
     * Creates the authority from the (encoded) parts, where the missing
     * host means the missing authority (no double slash), e.g. the
     * "mailto:a@b.c".
     *
     * @throws InvalidAuthorityException in case of the port is out of range
     */
    final protected function createAuthority(
        ?string $host,
        ?int $port,
        ?string $username,
        ?string $password,
    ): ?Authority {
        if ($host === null) {
            return null;
        }

        return new Authority(
            host: \rawurldecode($host),
            port: $port,
            userInfo: $this->createUserInfo($username, $password),
            printer: $this->authorityPrinter,
        );
    }

    /**
     * Creates the query from the (encoded) string, where the missing
     * string means the missing query (no question mark).
     *
     * @throws InvalidUriComponentExceptionInterface in case of the query
     *         factory rejects the query
     */
    final protected function createQuery(?string $query): ?QueryInterface
    {
        if ($query === null) {
            return null;
        }

        return $this->queries->createQueryFromString($query);
    }

    /**
     * Decodes the (encoded) fragment, where the missing fragment
     * (no number sign) is kept missing.
     */
    final protected static function createFragment(?string $fragment): ?string
    {
        if ($fragment === null) {
            return null;
        }

        return \rawurldecode($fragment);
    }

    /**
     * An empty user info (e.g. "http://@example.com") and an empty
     * password (e.g. "http://user:@example.com") are omitted.
     */
    private function createUserInfo(?string $username, ?string $password): ?UserInfo
    {
        $username = \rawurldecode($username ?? '');
        $password = \rawurldecode($password ?? '');

        if ($username === '' && $password === '') {
            return null;
        }

        if ($password === '') {
            $password = null;
        }

        return new UserInfo(
            username: $username,
            password: $password,
            printer: $this->userInfoPrinter,
        );
    }
}
