<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

/**
 * Represents the user information component of an {@see AuthorityInterface}.
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2.1
 */
interface UserInfoInterface extends UriComponentInterface
{
    /**
     * Gets the username of the user information component.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *       |--|
     *       |
     *    username
     * ```
     *
     * Please note that an empty username may indicate its absence, but
     * the presence of {@see UserInfoInterface}, for example:
     *
     * ```
     * abc://:pass@example.com
     *       |
     *  empty username
     * ```
     *
     * Note: The username is empty ONLY in case of the {@see $password} is
     *       defined, since the user information without both a username
     *       and a password is omitted (see {@see AuthorityInterface::$userInfo}).
     *
     * @link https://url.spec.whatwg.org/#concept-url-username
     */
    public string $username { get; }

    /**
     * Gets optional user password of the user information component.
     *
     * ```
     * abc://user:pass@example.com:123/path/data?k=val&k2=val2#frag
     *            |--|
     *            |
     *         password
     * ```
     *
     * Note: An empty and a missing password are NOT distinguished, both
     *       for a URI and for a URL: They are the same value ({@see null}).
     *
     * ```
     * abc://user:@example.com
     *           |
     *      no password
     *
     * abc://user@example.com
     *           |
     *      no password
     * ```
     *
     * @link https://url.spec.whatwg.org/#concept-url-password
     *
     * @var non-empty-string|null
     */
    public ?string $password { get; }
}
