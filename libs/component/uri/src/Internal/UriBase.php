<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Internal;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\IncompatibleUriComponentsException;
use Boson\Component\Uri\Rfc3986UriPrinter;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\UriInterface;

/**
 * Shared implementation of the URI and the URL.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
 *
 * @phpstan-sealed Uri|Url
 */
abstract class UriBase implements
    UriInterface,
    \JsonSerializable
{
    abstract public ?SchemeInterface $scheme { get; }

    /**
     * Gets the (decoded) username, a shortcut for
     * the `$uri->authority?->userInfo?->username`.
     *
     * ```
     * echo $uri; // "https://user:pass@example.com"
     *
     * assert($uri->username === 'user');
     * ```
     */
    public ?string $username {
        get => $this->authority?->userInfo?->username;
    }

    /**
     * Gets the (decoded) password, a shortcut for
     * the `$uri->authority?->userInfo?->password`.
     *
     * ```
     * echo $uri; // "https://user:pass@example.com"
     *
     * assert($uri->password === 'pass');
     * ```
     *
     * @var non-empty-string|null
     */
    public ?string $password {
        get => $this->authority?->userInfo?->password;
    }

    /**
     * Gets the (decoded) host, a shortcut for
     * the `$uri->authority?->host`.
     *
     * ```
     * echo $uri; // "https://example.com/path"
     *
     * assert($uri->host === 'example.com');
     * ```
     */
    public ?string $host {
        get => $this->authority?->host;
    }

    /**
     * Gets the (explicit) port, a shortcut for
     * the `$uri->authority?->port`.
     *
     * Note: The default port of the scheme is NOT taken into account.
     *
     * ```
     * echo $uri; // "https://example.com:8443"
     *
     * assert($uri->port === 8443);
     * ```
     *
     * @var int<0, 65535>|null
     */
    public ?int $port {
        get => $this->authority?->port;
    }

    /**
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    protected function __construct(
        public readonly ?AuthorityInterface $authority = null,
        public readonly PathInterface $path = new Path(),
        public readonly ?QueryInterface $query = null,
        public readonly ?string $fragment = null,
        private readonly UriPrinterInterface $printer = new Rfc3986UriPrinter(),
    ) {
        $this->assertComponentsCompatible();
    }

    /**
     * Returns a copy of the URI with the given authority,
     * the {@see null} removes it.
     *
     * ```
     * echo $uri; // "https://example.com/a"
     *
     * echo $uri->withAuthority(new Authority('example.org')); // "https://example.org/a"
     * echo $uri->withAuthority(null);                         // "https:/a"
     * ```
     *
     * @api
     *
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    final public function withAuthority(?AuthorityInterface $authority): static
    {
        $copy = clone($this, ['authority' => $authority]);
        $copy->assertComponentsCompatible();

        return $copy;
    }

    /**
     * Returns a copy of the URI with the given path.
     *
     * ```
     * echo $uri; // "https://example.com"
     *
     * echo $uri->withPath(new Path(['users'], true)); // "https://example.com/users"
     * ```
     *
     * @api
     *
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    final public function withPath(PathInterface $path): static
    {
        $copy = clone($this, ['path' => $path]);
        $copy->assertComponentsCompatible();

        return $copy;
    }

    /**
     * Returns a copy of the URI with the given query. The {@see null}
     * removes it, while an empty query keeps the question mark.
     *
     * ```
     * echo $uri; // "/users"
     *
     * echo $uri->withQuery(new Query(['page' => '2'])); // "/users?page=2"
     * echo $uri->withQuery(new Query());                // "/users?"
     * echo $uri->withQuery(null);                       // "/users"
     * ```
     *
     * @api
     */
    final public function withQuery(?QueryInterface $query): static
    {
        return clone($this, ['query' => $query]);
    }

    /**
     * Returns a copy of the URI with the given (decoded) fragment. The
     * {@see null} removes it, while an empty string keeps the number sign.
     *
     * ```
     * echo $uri; // "/users"
     *
     * echo $uri->withFragment('top'); // "/users#top"
     * echo $uri->withFragment('');    // "/users#"
     * echo $uri->withFragment(null);  // "/users"
     * ```
     *
     * @api
     */
    final public function withFragment(?string $fragment): static
    {
        return clone($this, ['fragment' => $fragment]);
    }

    /**
     * Returns a copy of the URI with the given printer.
     *
     * @api
     */
    final public function withPrinter(UriPrinterInterface $printer): static
    {
        return clone($this, ['printer' => $printer]);
    }

    /**
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    private function assertComponentsCompatible(): void
    {
        // Note: The checks use the segments of the path, not its string
        //       representation, since it depends on the printer of the path.

        // "http://example.com" + "users" = "http://example.comusers"
        if ($this->authority !== null && !$this->path->isEmpty && !$this->path->isAbsolute) {
            throw IncompatibleUriComponentsException::becausePathIsNotAbsolute($this->path->toString());
        }

        // "http:" + "//evil.com/x" = "http://evil.com/x", i.e. the absolute
        // path whose first segment is empty (but not the root path "/")
        if ($this->authority === null
            && $this->path->isAbsolute
            && $this->path->at(0) === ''
            && \count($this->path) > 1
        ) {
            throw IncompatibleUriComponentsException::becausePathLooksLikeAuthority($this->path->toString());
        }
    }

    /**
     * Checks whether the given value is a URI (or a URL) with
     * the equal components.
     *
     * ```
     * echo $uri; // "https://example.com"
     *
     * assert($uri->equals($sameUri) === true);
     * assert($uri->equals('https://example.com') === false);
     * ```
     */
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

    /**
     * Returns the (encoded) string defined by the printer.
     */
    final public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * The same as {@see toString()}.
     */
    final public function jsonSerialize(): string
    {
        return $this->toString();
    }

    final public function __toString(): string
    {
        return $this->toString();
    }
}
