<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri;

use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Value object representing URI reference.
 *
 * A URI reference is either a URI (contains a {@see $scheme}) or a relative
 * reference (does not contain a {@see $scheme}).
 *
 * The URI is structured as follows:
 *
 * ```
 * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
 * |-|   |-----------------------| |-------| |-----------| |--|
 * |                 |                 |           |          |
 * scheme        authority           path        query fragment
 * ```
 *
 * The {@see $path} is the only required component, although it may be
 * empty. All the other components are optional and are {@see null} in case
 * of the component is "undefined" (its delimiter is missing).
 *
 * ```
 * https://example.com/path     // scheme + authority + path
 * file:///etc/hosts            // scheme + authority (empty host) + path
 * mailto:user@example.com      // scheme + path
 * //example.com/path           // authority + path
 * /path?key=value              // path + query
 * #fragment                    // (empty) path + fragment
 * ```
 *
 * Note: An "undefined" component and an "empty" component are NOT the same:
 *       The `http://example.com/?` contains an empty query, while the
 *       `http://example.com/` does not contain a query at all.
 *
 * The values of the components (a path segment, a query parameter, a host,
 * a username, a password and a fragment) are provided decoded, i.e.
 * without percent-encoding, while a string representation of the URI and
 * of each of its components is encoded.
 *
 * ```
 * echo $uri; // "/hello%20world#some%20any"
 *
 * assert($uri->path->at(0) === 'hello world');
 * assert($uri->fragment === 'some any');
 * ```
 *
 * Note: The set of components and their types make it possible to describe
 *       a URI of the generic syntax (for example, the RFC 3986). However,
 *       the interface does NOT guarantee compliance with any specification:
 *       The rules of parsing, validation, normalization, comparison and
 *       encoding are defined by the implementation.
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3
 */
interface UriInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets the scheme of this {@see UriInterface}.
     *
     * The scheme refers to a specification for assigning identifiers within
     * that scheme. The scheme is defined for a URI and is undefined
     * ({@see null}) for a relative reference. Although scheme names are
     * case-insensitive, the canonical form is lowercase.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     * |-|
     * |
     * scheme
     * ```
     *
     * The {@see SchemeInterface} component of a URI.
     *
     * ```
     * echo $uri; // "http://example.com"
     *
     * assert((string) $uri->scheme === 'http');
     * ```
     *
     * The {@see SchemeInterface} component of a relative reference.
     *
     * ```
     * echo $uri; // "/hello/world"
     *
     * assert($uri->scheme === null);
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.1
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-4.2
     */
    public ?SchemeInterface $scheme { get; }

    /**
     * Gets the authority of this {@see UriInterface}.
     *
     * The authority is a hierarchical element for naming authority such that
     * the remainder of the URI is delegated to that authority. The authority
     * is preceded by a double slash ("//") and is terminated by the next
     * slash ("/"), question mark ("?"), number sign ("#") character or by
     * the end of the URI.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *       |-----------------------|
     *                   |
     *               authority
     * ```
     *
     * The {@see AuthorityInterface} component of a URI with authority.
     *
     * ```
     * echo $uri; // "http://example.org:8080/hello/world"
     *
     * assert((string) $uri->authority === 'example.org:8080');
     * ```
     *
     * The authority is defined (but its host is empty) in case of the
     * double slash ("//") is present.
     *
     * ```
     * echo $uri; // "file:///etc/hosts"
     *
     * assert($uri->authority !== null);
     * assert($uri->authority->host === '');
     * ```
     *
     * The {@see AuthorityInterface} component of a URI without authority.
     *
     * ```
     * echo $uri; // "mailto:user@example.com"
     *
     * assert($uri->authority === null);
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2
     */
    public ?AuthorityInterface $authority { get; }

    /**
     * Gets the path of this {@see UriInterface}.
     *
     * The path is always defined, though it may be empty (zero length).
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *                                 |-------|
     *                                     |
     *                                   path
     * ```
     *
     * In case of URI contains an authority, the path is either empty or
     * begins with a slash ("/") character.
     *
     * ```
     * echo $uri; // "http://example.com/hello/world"
     *
     * assert((string) $uri->path === '/hello/world');
     * ```
     *
     * In case of URI does not contain an authority, the path is an arbitrary
     * (absolute, rootless or empty) one.
     *
     * ```
     * echo $uri; // "mailto:user@example.com"
     *
     * assert((string) $uri->path === 'user@example.com');
     * ```
     *
     * ```
     * echo $uri; // "?key=value"
     *
     * assert($uri->path->isEmpty === true);
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.3
     */
    public PathInterface $path { get; }

    /**
     * Gets the query component of this {@see UriInterface}.
     *
     * The query component contains non-hierarchical data that, along with data
     * in the path component, serves to identify a resource within the scope of
     * the URI's scheme and naming authority (if any). The query component is
     * indicated by the first question mark ("?") character and terminated by a
     * number sign ("#") character or by the end of the URI.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *                                           |-----------|
     *                                                 |
     *                                               query
     * ```
     *
     * With a query component:
     *
     * ```
     * echo $uri; // "/hello/world?key=value&foo=bar"
     *
     * assert(count($uri->query) === 2);
     * ```
     *
     * With an empty query component (the question mark is present):
     *
     * ```
     * echo $uri; // "/hello/world?"
     *
     * assert($uri->query !== null);
     * assert(count($uri->query) === 0);
     * ```
     *
     * Without a query component (the question mark is missing):
     *
     * ```
     * echo $uri; // "/hello/world"
     *
     * assert($uri->query === null);
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.4
     */
    public ?QueryInterface $query { get; }

    /**
     * Gets the fragment component of this {@see UriInterface}.
     *
     * The fragment component is indicated by the presence of a number
     * sign ("#") character and terminated by the end of the URI.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *                                                         |--|
     *                                                            |
     *                                                     fragment
     * ```
     *
     * With a fragment component:
     *
     * ```
     * echo $uri; // "/hello/world#frag"
     *
     * assert($uri->fragment === 'frag');
     * ```
     *
     * With an empty fragment component (the number sign is present):
     *
     * ```
     * echo $uri; // "/hello/world#"
     *
     * assert($uri->fragment === '');
     * ```
     *
     * Without a fragment component (the number sign is missing):
     *
     * ```
     * echo $uri; // "/hello/world"
     *
     * assert($uri->fragment === null);
     * ```
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.5
     */
    public ?string $fragment { get; }

    /**
     * Returns a string representation of the URI.
     *
     * The result is ALWAYS the same as the result
     * of the {@see toString()} method.
     */
    public function __toString(): string;
}
