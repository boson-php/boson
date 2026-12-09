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
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Shared implementation of the {@see Rfc3986UriFactory} and the
 * {@see WhatWgUrlFactory}: Creates the components from the (encoded)
 * parts returned by the native parser.
 *
 * The path and the query are created by their factories (which define
 * their printers), while the authority and the user info are created
 * with the given printers.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri\Factory
 *
 * @phpstan-type UriComponentsType array{
 *     authority: Authority|null,
 *     path: PathInterface,
 *     query: QueryInterface|null,
 *     fragment: string|null,
 *     printer: UriPrinterInterface,
 * }
 *
 * @phpstan-sealed Rfc3986UriFactory|WhatWgUrlFactory
 */
abstract readonly class UriFactoryBase
{
    public function __construct(
        /**
         * Parses the path of the URI.
         */
        private UriPathFactoryInterface $paths,
        /**
         * Parses the query of the URI.
         */
        private UriQueryFactoryInterface $queries,
        /**
         * The printer of the created URIs.
         */
        private UriPrinterInterface $printer,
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
     * Creates the components shared by the URI and the URL, which are
     * passed to their constructors as the named arguments.
     *
     * @return UriComponentsType
     * @throws InvalidAuthorityException in case of the port is out of range
     * @throws InvalidUriComponentExceptionInterface in case of the path
     *         or the query factory rejects the component
     */
    final protected function createComponents(
        ?string $host,
        ?int $port,
        ?string $username,
        ?string $password,
        string $path,
        ?string $query,
        ?string $fragment,
    ): array {
        return [
            'authority' => $this->createAuthority($host, $port, $this->createUserInfo($username, $password)),
            'path' => $this->paths->createPathFromString($path),
            'query' => $query === null ? null : $this->queries->createQueryFromString($query),
            'fragment' => $fragment === null ? null : \rawurldecode($fragment),
            'printer' => $this->printer,
        ];
    }

    /**
     * The authority (the double slash) is missing in case of the host
     * is missing, e.g. "mailto:a@b.c".
     *
     * @throws InvalidAuthorityException in case of the port is out of range
     */
    private function createAuthority(?string $host, ?int $port, ?UserInfo $userInfo): ?Authority
    {
        if ($host === null) {
            return null;
        }

        return new Authority(
            host: \rawurldecode($host),
            port: $port,
            userInfo: $userInfo,
            printer: $this->authorityPrinter,
        );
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

        return new UserInfo($username, $password === '' ? null : $password, $this->userInfoPrinter);
    }
}
