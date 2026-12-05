<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\UriInterface;

/**
 * Implementation of the URI reference: Either a URI (with a scheme)
 * or a relative reference (without a scheme).
 *
 * @phpstan-sealed Url
 */
class Uri implements UriInterface
{
    /**
     * The scheme is a virtual (get-only) property, so the {@see Url}
     * can narrow its type to a non-nullable one.
     */
    public ?SchemeInterface $scheme {
        get => $this->schemeValue;
    }

    /**
     * Gets the username of the user info component.
     */
    public ?string $username {
        get => $this->authority?->userInfo?->username;
    }

    /**
     * Gets the password of the user info component.
     *
     * @var non-empty-string|null
     */
    public ?string $password {
        get => $this->authority?->userInfo?->password;
    }

    /**
     * Gets the host of the authority component.
     */
    public ?string $host {
        get => $this->authority?->host;
    }

    /**
     * Gets the port of the authority component.
     *
     * @var int<0, 65535>|null
     */
    public ?int $port {
        get => $this->authority?->port;
    }

    protected readonly ?SchemeInterface $schemeValue;

    /**
     * @throws InvalidUriComponentException in case of the path cannot be
     *         combined with the authority
     */
    public function __construct(
        ?SchemeInterface $scheme = null,
        public readonly ?AuthorityInterface $authority = null,
        public readonly PathInterface $path = new Path(),
        public readonly ?QueryInterface $query = null,
        public readonly ?string $fragment = null,
    ) {
        $this->schemeValue = $scheme;

        // "http://example.com" + "users" = "http://example.comusers"
        if ($authority !== null && !$path->isEmpty && !$path->isAbsolute) {
            throw InvalidUriComponentException::becausePathIsNotAbsolute($path->toString());
        }

        // "http:" + "//evil.com/x" = "http://evil.com/x"
        if ($authority === null && \str_starts_with($path->toString(), '//')) {
            throw InvalidUriComponentException::becausePathLooksLikeAuthority($path->toString());
        }
    }

    final public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof UriInterface
                && $other->fragment === $this->fragment
                && ($other->scheme === $this->scheme
                    || $other->scheme?->equals($this->scheme) === true)
                && ($other->authority === $this->authority
                    || $other->authority?->equals($this->authority) === true)
                && $other->path->equals($this->path)
                && ($other->query === $this->query
                    || $other->query?->equals($this->query) === true));
    }

    final public function toString(): string
    {
        $result = '';

        if ($this->scheme !== null) {
            $result .= $this->scheme . ':';
        }

        if ($this->authority !== null) {
            $result .= '//' . $this->authority;
        }

        $result .= $this->path;

        if ($this->query !== null) {
            $result .= '?' . $this->query;
        }

        if ($this->fragment !== null) {
            $result .= '#' . \rawurlencode($this->fragment);
        }

        return $result;
    }

    final public function __toString(): string
    {
        return $this->toString();
    }
}
