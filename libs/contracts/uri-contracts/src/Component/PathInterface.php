<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;
use Boson\Contracts\Uri\UriInterface;

/**
 * Represents the path component of an {@see UriInterface}.
 *
 * The path is a sequence of segments separated by a slash ("/") character
 * and is completely described by the {@see $isAbsolute} flag and the list
 * of its segments. A segment may be empty (zero length).
 *
 * ```
 * | path     | isAbsolute | segments       |
 * |----------|------------|----------------|
 * |          | false      | []             |
 * | /        | true       | ['']           |
 * | /a       | true       | ['a']          |
 * | /a/      | true       | ['a', '']      |
 * | /a//b    | true       | ['a', '', 'b'] |
 * | a/b      | false      | ['a', 'b']     |
 * ```
 *
 * To ensure that each path has only one representation, the following
 * rules MUST be observed:
 *
 * - An absolute path contains at least one segment and each of its
 *   segments is preceded by a slash ("/") character.
 * - The first segment of a non-absolute (rootless) path is not empty and
 *   its segments are delimited by a slash ("/") character.
 * - An empty path contains no segments and is not absolute.
 *
 * Note: A trailing slash is not a separate attribute of the path: It
 *       means that the last segment of the path is empty.
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.3
 * @link https://url.spec.whatwg.org/#url-path
 *
 * @template-extends \Traversable<int<0, max>, string>
 * @template-extends \ArrayAccess<int<0, max>, string>
 */
interface PathInterface extends
    UriComponentInterface,
    \Traversable,
    \ArrayAccess,
    \Countable
{
    /**
     * Indicates whether the path is absolute (starts with a leading slash).
     *
     * An absolute path starts with a slash ("/") character (e.g. "/users/profile"),
     * while a relative path does not (e.g. "users/profile").
     */
    public bool $isAbsolute {
        get;
    }

    /**
     * Indicates whether the path is empty (has no segments).
     *
     * Note: The root path ("/") is NOT empty, since it contains
     *       one (empty) segment.
     */
    public bool $isEmpty {
        get;
    }

    /**
     * Gets the absolute path as a string.
     *
     * When retrieving an explicit absolute path, the
     * leading and the trailing empty segments (the leading and the
     * trailing slashes) are ignored, while the empty segments between
     * others are kept. This means that the value ALWAYS starts with
     * a single slash and never ends with a slash (except the root "/").
     *
     * ```
     * | path    | absolute |
     * |---------|----------|
     * |         | /        |
     * | /       | /        |
     * | /a/b/   | /a/b     |
     * | //a/b   | /a/b     |
     * | /a//b   | /a//b    |
     * | a/b     | /a/b     |
     * ```
     *
     * This behavior is intended for convenience when compared with the
     * desired value and to avoid possible comparison errors.
     *
     * ```
     * // uri = http://example.com
     *
     * if ($uri->path->absolute === '/') {
     *     ...
     * }
     * ```
     *
     * Note: The leading empty segments are ignored, since a value starting
     *       with a double slash is NOT a path when used as a URI reference
     *       (e.g. in the "Location" header), but an authority. Otherwise,
     *       the "http://example.com//evil.com/" path would redirect to the
     *       "evil.com" host, like in the CVE-2018-14574 (open redirect in
     *       the Django CommonMiddleware).
     *
     * ```
     * // uri = http://example.com//evil.com/
     *
     * header('Location: ' . $uri->path->absolute); // "/evil.com"
     * ```
     *
     * Note: The resulting string MUST be escaped into URI format according
     *       to the specification (specification standard may be implementation
     *       dependent, e.g. WHATWG URL Standard, RFC 3986, etc.)
     *
     * @link https://nvd.nist.gov/vuln/detail/CVE-2018-14574
     * @link https://url.spec.whatwg.org/
     * @link https://datatracker.ietf.org/doc/html/rfc3986
     *
     * @var non-empty-string
     */
    public string $absolute {
        get;
    }

    /**
     * Gets the relative path as a string.
     *
     * When retrieving an explicit relative path, the
     * leading and the trailing empty segments (the leading and the
     * trailing slashes) are ignored, while the empty segments between
     * others are kept. This means that the value never starts and never
     * ends with a slash.
     *
     * ```
     * | path    | relative |
     * |---------|----------|
     * |         |          |
     * | /       |          |
     * | /a/b/   | a/b      |
     * | //a/b   | a/b      |
     * | /a//b   | a//b     |
     * | a/b     | a/b      |
     * ```
     *
     * This behavior is intended for convenience when compared with the
     * desired value and to avoid possible comparison errors.
     *
     * ```
     * // uri = http://example.com/home
     *
     * if ($uri->path->relative === 'home') {
     *     ...
     * }
     * ```
     *
     * Note: The resulting string MUST be escaped into URI format according
     *       to the specification (specification standard may be implementation
     *       dependent, e.g. WHATWG URL Standard, RFC 3986, etc.)
     *
     * @link https://url.spec.whatwg.org/
     * @link https://datatracker.ietf.org/doc/html/rfc3986
     */
    public string $relative {
        get;
    }

    /**
     * Returns the path segment at the specified position (index). If there
     * is no data at the passed index, it returns {@see null}.
     *
     * The path (segment) value is returned decoded (without percent-encoding).
     *
     * Note: The {@see null} means that there is no segment at the passed
     *       index, while an empty string is an existing (empty) segment.
     *
     * @param int<0, max> $index
     *
     * @throws InvalidArgumentExceptionInterface in case of an invalid path index is provided
     */
    public function at(int $index): ?string;

    /**
     * Returns {@see true} if the path contains the given segment.
     * Otherwise, returns {@see false}.
     *
     * The URI path component is generally CASE-SENSITIVE according to the
     * RFC 3986.
     *
     * The path (segment) value is expected decoded (without percent-encoding).
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986
     */
    public function contains(string $segment): bool;

    /**
     * @return int<0, max>
     */
    public function count(): int;
}
