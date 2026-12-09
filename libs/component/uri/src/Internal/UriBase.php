<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Internal;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\IncompatibleUriComponentsException;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\UriInterface;

/**
 * Shared implementation of the {@see Uri} and the {@see Url}.
 *
 * The {@see Url} does NOT extend the {@see Uri}, since the scheme of the
 * URL cannot be removed, so the URL cannot substitute the URI everywhere
 * (e.g. in case of the {@see Uri::withScheme()} with {@see null}).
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
    /**
     * The scheme is declared by the subclass, since the scheme of the
     * {@see Url} is non-nullable.
     */
    abstract public ?SchemeInterface $scheme { get; }

    /**
     * Gets the (decoded) username of the user info component.
     *
     * A shortcut for the `$uri->authority?->userInfo?->username`.
     *
     * ```
     * echo $uri; // "https://user:pass@example.com"
     *
     * assert($uri->username === 'user');
     * ```
     *
     * ```
     * echo $uri; // "https://example.com"
     *
     * assert($uri->username === null);
     * ```
     */
    public ?string $username {
        get => $this->authority?->userInfo?->username;
    }

    /**
     * Gets the (decoded) password of the user info component.
     *
     * A shortcut for the `$uri->authority?->userInfo?->password`.
     *
     * ```
     * echo $uri; // "https://user:pass@example.com"
     *
     * assert($uri->password === 'pass');
     * ```
     *
     * ```
     * echo $uri; // "https://user@example.com"
     *
     * assert($uri->password === null);
     * ```
     *
     * @var non-empty-string|null
     */
    public ?string $password {
        get => $this->authority?->userInfo?->password;
    }

    /**
     * Gets the (decoded) host of the authority component.
     *
     * A shortcut for the `$uri->authority?->host`.
     *
     * ```
     * echo $uri; // "https://example.com/path"
     *
     * assert($uri->host === 'example.com');
     * ```
     *
     * ```
     * echo $uri; // "mailto:user@example.com"
     *
     * assert($uri->host === null);
     * ```
     */
    public ?string $host {
        get => $this->authority?->host;
    }

    /**
     * Gets the (explicit) port of the authority component.
     *
     * A shortcut for the `$uri->authority?->port`. The default port
     * of the scheme is NOT taken into account.
     *
     * ```
     * echo $uri; // "https://example.com:8443"
     *
     * assert($uri->port === 8443);
     * ```
     *
     * ```
     * echo $uri; // "https://example.com"
     *
     * assert($uri->port === null);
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
    ) {
        $this->assertComponentsCompatible();
    }

    /**
     * Returns a copy of the URI with the given authority.
     *
     * The {@see null} removes the authority.
     *
     * ```
     * $uri = new Uri(Scheme::Https, new Authority('example.com'), new Path(['a'], true));
     *
     * echo $uri->withAuthority(new Authority('example.org')); // "https://example.org/a"
     * echo $uri->withAuthority(null);                         // "https:/a"
     * ```
     *
     * The path of a URI with an authority must be empty or absolute, and
     * the path of a URI without an authority cannot start with "//".
     *
     * ```
     * $uri = new Uri(path: new Path(['a']));
     *
     * $uri->withAuthority(new Authority('example.com')); // IncompatibleUriComponentsException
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
     * $uri = new Uri(Scheme::Https, new Authority('example.com'));
     *
     * echo $uri->withPath(new Path(['users'], true)); // "https://example.com/users"
     * echo $uri->withPath(new Path());                // "https://example.com"
     * ```
     *
     * The path of a URI with an authority must be empty or absolute, and
     * the path of a URI without an authority cannot start with "//".
     *
     * ```
     * $uri->withPath(new Path(['users'])); // IncompatibleUriComponentsException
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
     * Returns a copy of the URI with the given query.
     *
     * The {@see null} removes the query, while an empty query
     * keeps the question mark.
     *
     * ```
     * $uri = new Uri(path: new Path(['users'], true));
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
     * Returns a copy of the URI with the given (decoded) fragment.
     *
     * The {@see null} removes the fragment, while an empty string
     * keeps the number sign.
     *
     * ```
     * $uri = new Uri(path: new Path(['users'], true));
     *
     * echo $uri->withFragment('top');      // "/users#top"
     * echo $uri->withFragment('some any'); // "/users#some%20any"
     * echo $uri->withFragment('');         // "/users#"
     * echo $uri->withFragment(null);       // "/users"
     * ```
     *
     * @api
     */
    final public function withFragment(?string $fragment): static
    {
        return clone($this, ['fragment' => $fragment]);
    }

    /**
     * @throws IncompatibleUriComponentsException in case of the path cannot be
     *         combined with the authority
     */
    private function assertComponentsCompatible(): void
    {
        // "http://example.com" + "users" = "http://example.comusers"
        if ($this->authority !== null && !$this->path->isEmpty && !$this->path->isAbsolute) {
            throw IncompatibleUriComponentsException::becausePathIsNotAbsolute($this->path->toString());
        }

        // "http:" + "//evil.com/x" = "http://evil.com/x"
        if ($this->authority === null && \str_starts_with($this->path->toString(), '//')) {
            throw IncompatibleUriComponentsException::becausePathLooksLikeAuthority($this->path->toString());
        }
    }

    /**
     * Checks whether the given value is a URI with the equal components.
     *
     * The URI and the URL with the same components are equal.
     *
     * ```
     * $uri = new Uri(Scheme::Https, new Authority('example.com'));
     *
     * assert($uri->equals(new Uri(Scheme::Https, new Authority('example.com'))) === true);
     * assert($uri->equals(new Url(Scheme::Https, new Authority('example.com'))) === true);
     * assert($uri->equals(new Uri(Scheme::Http, new Authority('example.com'))) === false);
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
     * Returns the (encoded) string representation of the URI.
     *
     * ```
     * $uri = new Uri(
     *     scheme: Scheme::Https,
     *     authority: new Authority('example.com', 8080),
     *     path: new Path(['hello world'], true),
     *     query: new Query(['page' => '2']),
     *     fragment: 'top',
     * );
     *
     * assert($uri->toString() === 'https://example.com:8080/hello%20world?page=2#top');
     * ```
     */
    final public function toString(): string
    {
        $result = '';

        if ($this->scheme !== null) {
            $result .= $this->scheme . ':';
        }

        if ($this->authority !== null) {
            $result .= '//' . $this->authority;
        }

        $path = $this->path->toString();

        if ($this->scheme === null && $this->authority === null) {
            $path = self::escapeSchemeLikePath($path);
        }

        $result .= $path;

        if ($this->query !== null) {
            $result .= '?' . $this->query;
        }

        if ($this->fragment !== null) {
            $result .= '#' . PercentEncoder::fragment($this->fragment);
        }

        return $result;
    }

    /**
     * The colon is allowed in a path segment, but the first segment of
     * a relative reference containing a colon is read as a scheme
     * ("a:b" is the "a" scheme with the "b" path), so the colons of this
     * segment are encoded. The colons of other segments, and of any
     * segment of a URI with a scheme (e.g. "urn:isbn:0451"), are kept.
     *
     * ```
     * echo new Uri(path: new Path(['a:b', 'c:d'])); // "a%3Ab/c:d"
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-4.2
     */
    private static function escapeSchemeLikePath(string $path): string
    {
        $length = \strcspn($path, '/');

        if (!\str_contains(\substr($path, 0, $length), ':')) {
            return $path;
        }

        return \str_replace(':', '%3A', \substr($path, 0, $length))
            . \substr($path, $length);
    }

    /**
     * Returns the (encoded) string representation of the URI
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(['url' => $url]); // {"url":"https:\/\/example.com"}
     * ```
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
