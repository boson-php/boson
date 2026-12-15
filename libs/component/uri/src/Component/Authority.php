<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\Authority\Rfc3986AuthorityPrinter;
use Boson\Component\Uri\Exception\InvalidAuthorityException;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\UserInfoInterface;

/**
 * Implementation of the authority component of the URI.
 *
 * ```
 * $authority = new Authority('example.com', 8080, new UserInfo('user', 'pass'));
 *
 * echo $authority; // "user:pass@example.com:8080"
 * ```
 */
final readonly class Authority implements
    AuthorityInterface,
    \JsonSerializable
{
    public ?int $port;

    /**
     * Creates the authority from the (decoded) host, the port
     * and the user info.
     *
     * ```
     * echo new Authority('example.com');       // "example.com"
     * echo new Authority('example.com', 8080); // "example.com:8080"
     * ```
     *
     * @throws InvalidAuthorityException in case of the port is out of
     *         range or the user info contains no credentials
     */
    public function __construct(
        public string $host = '',
        ?int $port = null,
        public ?UserInfoInterface $userInfo = null,
        private AuthorityPrinterInterface $printer = new Rfc3986AuthorityPrinter(),
    ) {
        if ($port !== null && ($port < 0 || $port > 65535)) {
            throw InvalidAuthorityException::becausePortIsOutOfRange($port);
        }

        $this->port = $port;

        if ($userInfo !== null && $userInfo->username === '' && $userInfo->password === null) {
            throw InvalidAuthorityException::becauseUserInfoHasNoCredentials();
        }
    }

    /**
     * Creates the authority from another implementation of the
     * {@see AuthorityInterface}. An instance of this class is returned as is.
     *
     * @api
     */
    public static function from(AuthorityInterface $authority): self
    {
        if ($authority instanceof self) {
            return $authority;
        }

        return new self(
            host: $authority->host,
            port: $authority->port,
            userInfo: $authority->userInfo,
        );
    }

    /**
     * Returns a copy of the authority with the given (decoded) host.
     *
     * ```
     * $authority = new Authority('example.com', 8080);
     *
     * echo $authority->withHost('example.org'); // "example.org:8080"
     * ```
     *
     * @api
     */
    public function withHost(string $host): self
    {
        return new self(
            host: $host,
            port: $this->port,
            userInfo: $this->userInfo,
            printer: $this->printer,
        );
    }

    /**
     * Returns a copy of the authority with the given port,
     * the {@see null} removes it.
     *
     * ```
     * $authority = new Authority('example.com');
     *
     * echo $authority->withPort(8080); // "example.com:8080"
     * ```
     *
     * @api
     *
     * @param int<0, 65535>|null $port
     *
     * @throws InvalidAuthorityException in case of the port is out of range
     */
    public function withPort(?int $port): self
    {
        return new self(
            host: $this->host,
            port: $port,
            userInfo: $this->userInfo,
            printer: $this->printer,
        );
    }

    /**
     * Returns a copy of the authority with the given user info,
     * the {@see null} removes it.
     *
     * ```
     * $authority = new Authority('example.com');
     *
     * echo $authority->withUserInfo(new UserInfo('user', 'pass')); // "user:pass@example.com"
     * ```
     *
     * @api
     *
     * @throws InvalidAuthorityException in case of the user info contains
     *         no credentials
     */
    public function withUserInfo(?UserInfoInterface $userInfo): self
    {
        return new self(
            host: $this->host,
            port: $this->port,
            userInfo: $userInfo,
            printer: $this->printer,
        );
    }

    /**
     * Returns a copy of the authority with the given printer.
     *
     * @api
     */
    public function withPrinter(AuthorityPrinterInterface $printer): self
    {
        return clone($this, ['printer' => $printer]);
    }

    /**
     * Checks whether the given value is an authority with the same
     * (decoded) host, port and user info. The printer is NOT compared.
     *
     * ```
     * $authority = new Authority('example.com', 8080);
     *
     * assert($authority->equals(new Authority('example.com', 8080)) === true);
     * assert($authority->equals(new Authority('example.com')) === false);
     * assert($authority->equals('example.com:8080') === false);
     * ```
     *
     * Note: The host is compared as is, so the hosts in a different
     *       case are NOT equal.
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof AuthorityInterface
                && $other->host === $this->host
                && $other->port === $this->port
                && ($other->userInfo === $this->userInfo
                    || $other->userInfo?->equals($this->userInfo) === true));
    }

    /**
     * Returns the (encoded) string defined by the printer.
     *
     * ```
     * assert(new Authority('my host', 8080)->toString() === 'my%20host:8080');
     * ```
     */
    public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * The same as {@see toString()}.
     */
    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
