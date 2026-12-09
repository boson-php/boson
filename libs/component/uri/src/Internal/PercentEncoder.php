<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Internal;

/**
 * Percent-encodes the (decoded) values of the URI components.
 *
 * Each component keeps its own set of the allowed characters as is,
 * since a percent-encoded reserved character is NOT equivalent to the
 * character itself, so the "#/users/42" and the "#%2Fusers%2F42" are
 * different URIs. Any other byte is encoded (as uppercase hex).
 *
 * The sets are based on the RFC 3986 grammar, where
 *
 * ```
 * unreserved = ALPHA / DIGIT / "-" / "." / "_" / "~"
 * sub-delims = "!" / "$" / "&" / "'" / "(" / ")" / "*" / "+" / "," / ";" / "="
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-2
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
 */
final class PercentEncoder
{
    /**
     * reg-name = *( unreserved / pct-encoded / sub-delims )
     */
    private const string HOST = '/[^a-zA-Z0-9\-._~!$&\'()*+,;=]+/';

    /**
     * IP-literal = "[" ( IPv6address / IPvFuture ) "]"
     *
     * The brackets cannot contain the URI delimiters ("/", "?", "#",
     * "@", "[" and "]"), otherwise the host is NOT an IP literal, but
     * a reg-name (e.g. "[x]@evil.com]").
     */
    private const string IP_LITERAL = '/^\[[a-zA-Z0-9\-._~!$&\'()*+,;=:%]+]$/';

    /**
     * userinfo = *( unreserved / pct-encoded / sub-delims / ":" )
     *
     * The ":" delimits the username from the password, so it is
     * encoded in the username and kept in the password.
     */
    private const string USERNAME = '/[^a-zA-Z0-9\-._~!$&\'()*+,;=]+/';

    private const string PASSWORD = '/[^a-zA-Z0-9\-._~!$&\'()*+,;=:]+/';

    /**
     * segment = *pchar
     * pchar   = unreserved / pct-encoded / sub-delims / ":" / "@"
     */
    private const string PATH_SEGMENT = '/[^a-zA-Z0-9\-._~!$&\'()*+,;=:@]+/';

    /**
     * query = *( pchar / "/" / "?" )
     *
     * The "&" and "=" delimit the parameters, the "+" is decoded as
     * a space (by the "application/x-www-form-urlencoded" parsers),
     * and the ";" is a parameter delimiter in some legacy parsers,
     * so all of them are encoded in a parameter name and value.
     */
    private const string QUERY_PARAMETER = '/[^a-zA-Z0-9\-._~!$\'()*,:@\/?]+/';

    /**
     * fragment = *( pchar / "/" / "?" )
     */
    private const string FRAGMENT = '/[^a-zA-Z0-9\-._~!$&\'()*+,;=:@\/?]+/';

    public static function host(string $host): string
    {
        if (\preg_match(self::IP_LITERAL, $host) === 1) {
            // The "%" is the IPv6 zone ID delimiter, e.g. "[fe80::1%25eth0]"
            return \str_replace('%', '%25', $host);
        }

        return self::encode(self::HOST, $host);
    }

    public static function username(string $username): string
    {
        return self::encode(self::USERNAME, $username);
    }

    public static function password(string $password): string
    {
        return self::encode(self::PASSWORD, $password);
    }

    public static function pathSegment(string $segment): string
    {
        return self::encode(self::PATH_SEGMENT, $segment);
    }

    public static function queryParameter(string $nameOrValue): string
    {
        return self::encode(self::QUERY_PARAMETER, $nameOrValue);
    }

    public static function fragment(string $fragment): string
    {
        return self::encode(self::FRAGMENT, $fragment);
    }

    /**
     * Encodes each run of the bytes NOT matched by the allowed set.
     *
     * @param non-empty-string $pattern
     */
    private static function encode(string $pattern, string $value): string
    {
        return \preg_replace_callback($pattern, static fn(array $match): string
            => \rawurlencode($match[0]), $value)
            ?? throw new \LogicException(\preg_last_error_msg());
    }
}
