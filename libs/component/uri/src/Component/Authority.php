<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidAuthorityException;
use Boson\Component\Uri\Internal\PercentEncoder;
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
 *
 * The values are provided decoded, while the string representation
 * is encoded.
 *
 * ```
 * $authority = new Authority('my host');
 *
 * assert($authority->host === 'my host');
 * assert((string) $authority === 'my%20host');
 * ```
 */
final readonly class Authority implements
    AuthorityInterface,
    \JsonSerializable
{
    /**
     * @var int<0, 65535>|null
     */
    public ?int $port;

    /**
     * Creates the authority from the (decoded) host, the port
     * and the user info.
     *
     * The host may be empty (e.g. "file:///etc/hosts").
     *
     * ```
     * echo new Authority('example.com');            // "example.com"
     * echo new Authority('example.com', 8080);      // "example.com:8080"
     * echo new Authority('[::1]', 8080);            // "[::1]:8080"
     * echo new Authority(userInfo: new UserInfo('user')); // "user@"
     * ```
     *
     * The port must be in range 0..65535, and the user info must contain
     * a username or a password (the missing user info is {@see null}).
     *
     * ```
     * new Authority('example.com', 65536);             // InvalidAuthorityException
     * new Authority('example.com', userInfo: new UserInfo('')); // InvalidAuthorityException
     * ```
     *
     * @throws InvalidAuthorityException in case of the port is out of
     *         range or the user info contains no credentials
     */
    public function __construct(
        public string $host = '',
        ?int $port = null,
        public ?UserInfoInterface $userInfo = null,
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
     * Returns an authority instance from another implementation
     * of the {@see AuthorityInterface}.
     *
     * The instance of this class is returned as is.
     *
     * ```
     * $authority = Authority::from($otherAuthority);
     *
     * assert($authority instanceof Authority);
     * assert($authority->equals($otherAuthority));
     * ```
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
     */
    public function withHost(string $host): self
    {
        return new self(
            host: $host,
            port: $this->port,
            userInfo: $this->userInfo,
        );
    }

    /**
     * Returns a copy of the authority with the given port.
     *
     * The {@see null} removes the port.
     *
     * ```
     * $authority = new Authority('example.com');
     *
     * echo $authority->withPort(8080);                // "example.com:8080"
     * echo $authority->withPort(8080)->withPort(null); // "example.com"
     * ```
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
        );
    }

    /**
     * Returns a copy of the authority with the given user info.
     *
     * The {@see null} removes the user info.
     *
     * ```
     * $authority = new Authority('example.com');
     *
     * echo $authority->withUserInfo(new UserInfo('user', 'pass')); // "user:pass@example.com"
     * echo $authority->withUserInfo(null);                         // "example.com"
     * ```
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
        );
    }

    /**
     * Checks whether the given value is an authority with the same
     * (decoded) host, port and user info.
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
     * Returns the (encoded) string representation of the authority.
     *
     * ```
     * $authority = new Authority('my host', 8080, new UserInfo('user', 'p@ss'));
     *
     * assert($authority->toString() === 'user:p%40ss@my%20host:8080');
     * ```
     *
     * An IP literal (a host in square brackets) keeps its brackets
     * and colons, while the zone ID delimiter ("%") is encoded.
     *
     * ```
     * assert(new Authority('[::1]')->toString() === '[::1]');
     * assert(new Authority('[fe80::1%eth0]')->toString() === '[fe80::1%25eth0]');
     * ```
     *
     * A host in square brackets containing the URI delimiters is NOT
     * an IP literal, so it is encoded as any other host.
     *
     * ```
     * assert(new Authority('[x]@evil.com]')->toString() === '%5Bx%5D%40evil.com%5D');
     * ```
     */
    public function toString(): string
    {
        $result = PercentEncoder::host($this->host);

        if ($this->port !== null) {
            $result .= ':' . $this->port;
        }

        if ($this->userInfo !== null) {
            $result = $this->userInfo . '@' . $result;
        }

        return $result;
    }

    /**
     * Returns the (encoded) string representation of the authority
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(new Authority('example.com', 8080)); // "example.com:8080"
     * ```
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
