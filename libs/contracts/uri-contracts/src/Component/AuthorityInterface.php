<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

use Boson\Contracts\Uri\UriInterface;

/**
 * Represents the authority component of an {@see UriInterface}.
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2
 */
interface AuthorityInterface extends UriComponentInterface
{
    /**
     * The userinfo subcomponent may consist of a username and, optionally,
     * scheme-specific information about how to gain authorization to access
     * the resource. The user information, if present, is followed by a
     * commercial at-sign (`@`) that delimits it from the host.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *       |-------|
     *           |
     *       user info
     * ```
     *
     * The user information is defined in case of the URI includes
     * credentials, i.e. the username or the password is not empty.
     * Otherwise, it is omitted (defined as {@see null}).
     *
     * ```
     * abc://@example.com
     *       |
     *  no user info
     * ```
     *
     * @link https://url.spec.whatwg.org/#include-credentials
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2.1
     */
    public ?UserInfoInterface $userInfo { get; }

    /**
     * The host subcomponent of authority is identified by an IP literal
     * encapsulated within square brackets, an IPv4 address in
     * dotted-decimal form, or a registered name.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *                 |---------|
     *                      |
     *                    host
     * ```
     *
     * The host is always defined in case of the authority is defined,
     * though it may be empty (zero length).
     *
     * ```
     * file:///etc/hosts
     *        |
     *    empty host
     * ```
     *
     * In case of the authority (the double slash) is missing, then the
     * whole {@see UriInterface::$authority} is omitted (defined as {@see null}).
     *
     * Note: An IP literal (IPv6 address) is provided together with
     *       its square brackets, for example `[::1]`.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2.2
     */
    public string $host { get; }

    /**
     * The port subcomponent of authority is designated by an optional port
     * number in decimal following the host and delimited from it by a
     * single colon (':') character.
     *
     * Each scheme also may define a default port: For example, the `HTTP`
     * scheme defines a default port of `80`, corresponding to its reserved
     * `TCP` port number. The type of port designated by the port number
     * (e.g., `TCP`, `UDP`, `SCTP`) is defined by the URI scheme.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *                             |-|
     *                              |
     *                            port
     * ```
     *
     * Note: The port is a 16-bit unsigned integer, both for a URI and
     *       for a URL. Although the RFC-3986, section 3.2.3, allows an
     *       arbitrary number of digits, the port outside the `0..65535`
     *       range (like in the WHATWG URL Standard) is not supported.
     *
     * @link https://url.spec.whatwg.org/#concept-url-port
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2.3
     *
     * @var int<0, 65535>|null
     */
    public ?int $port { get; }
}
