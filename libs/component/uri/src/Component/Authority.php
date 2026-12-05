<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\UserInfoInterface;

final readonly class Authority implements AuthorityInterface
{
    /**
     * @var int<0, 65535>|null
     */
    public ?int $port;

    /**
     * @throws InvalidUriComponentException in case of the port is out of
     *         range or the user info contains no credentials
     */
    public function __construct(
        /**
         * The host, may be empty (e.g. "file:///").
         */
        public string $host = '',
        ?int $port = null,
        public ?UserInfoInterface $userInfo = null,
    ) {
        if ($port !== null && ($port < 0 || $port > 65535)) {
            throw InvalidUriComponentException::becausePortIsOutOfRange($port);
        }

        $this->port = $port;

        if ($userInfo !== null && $userInfo->username === '' && $userInfo->password === null) {
            throw InvalidUriComponentException::becauseUserInfoHasNoCredentials();
        }
    }

    /**
     * Returns an authority instance from another one.
     *
     * @api
     */
    public static function from(AuthorityInterface $authority): self
    {
        if ($authority instanceof self) {
            return $authority;
        }

        return new self($authority->host, $authority->port, $authority->userInfo);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof AuthorityInterface
                && $other->host === $this->host
                && $other->port === $this->port
                && ($other->userInfo === $this->userInfo
                    || $other->userInfo?->equals($this->userInfo) === true));
    }

    public function toString(): string
    {
        // An IP literal (e.g. "[::1]") is provided as is, since its
        // brackets and colons are part of the host syntax
        $result = \str_starts_with($this->host, '[') && \str_ends_with($this->host, ']')
            ? $this->host
            : \rawurlencode($this->host);

        if ($this->port !== null) {
            $result .= ':' . $this->port;
        }

        if ($this->userInfo !== null) {
            $result = $this->userInfo . '@' . $result;
        }

        return $result;
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
