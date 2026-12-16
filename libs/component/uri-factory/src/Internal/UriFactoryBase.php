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
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri\Factory
 *
 * @phpstan-sealed Rfc3986UriFactory|WhatWgUrlFactory
 */
abstract readonly class UriFactoryBase
{
    public function __construct(
        protected UriPathFactoryInterface $paths,
        private UriQueryFactoryInterface $queries,
        protected UriPrinterInterface $printer,
        private AuthorityPrinterInterface $authorityPrinter,
        private UserInfoPrinterInterface $userInfoPrinter,
    ) {}

    /**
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

    final protected static function createFragment(?string $fragment): ?string
    {
        if ($fragment === null) {
            return null;
        }

        return \rawurldecode($fragment);
    }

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
