<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Authority;

use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\Component\AuthorityInterface;

/**
 * Prints the authority by the RFC 3986 rules: The host is printed with the
 * minimal percent-encoding, while the user info is printed by its own
 * printer.
 *
 * ```
 * echo new Rfc3986AuthorityPrinter()->print(new Authority('my host', 8080, new UserInfo('user'))); // "user@my%20host:8080"
 * ```
 *
 * An IP literal keeps its brackets and colons, while the zone ID delimiter
 * ("%") is encoded, since the host is decoded. A host in square brackets
 * containing the URI delimiters is NOT an IP literal, so it is encoded
 * as any other host.
 *
 * ```
 * $printer = new Rfc3986AuthorityPrinter();
 *
 * echo $printer->print(new Authority('[::1]'));          // "[::1]"
 * echo $printer->print(new Authority('[fe80::1%eth0]')); // "[fe80::1%25eth0]"
 * echo $printer->print(new Authority('[x]@evil.com]'));  // "%5Bx%5D%40evil.com%5D"
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.2
 *
 * @api
 */
final readonly class Rfc3986AuthorityPrinter extends Printer implements AuthorityPrinterInterface
{
    /**
     * The reserved characters allowed by the "reg-name" rule (the
     * unreserved ones are never encoded).
     *
     * ```
     * reg-name = *( unreserved / pct-encoded / sub-delims )
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array HOST = ['!', '$', '&', "'", '(', ')', '*', '+', ',', ';', '='];

    /**
     * The characters allowed in the IP literal, so the zone ID delimiter
     * ("%") is the only encoded one, since the host is decoded (e.g. the
     * "[fe80::1%eth0]" is printed as "[fe80::1%25eth0]").
     *
     * ```
     * IP-literal = "[" ( IPv6address / IPvFuture ) "]"
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array IP_LITERAL = [...self::HOST, ':', '[', ']'];

    /**
     * The IP literal ("[::1]") whose brackets do NOT contain the URI
     * delimiters ("/", "?", "#", "@", "[" and "]"), otherwise the host is
     * a "reg-name" (e.g. "[x]@evil.com]").
     */
    private const string IP_LITERAL_PATTERN = '/^\[[a-zA-Z0-9\-._~!$&\'()*+,;=:%]+]$/';

    public function print(AuthorityInterface $authority): string
    {
        $result = self::printHost($authority->host);

        if ($authority->port !== null) {
            $result .= ':' . $authority->port;
        }

        if ($authority->userInfo !== null) {
            $result = $authority->userInfo->toString() . '@' . $result;
        }

        return $result;
    }

    private static function printHost(string $host): string
    {
        if (\preg_match(self::IP_LITERAL_PATTERN, $host) === 1) {
            return self::encode($host, self::IP_LITERAL);
        }

        return self::encode($host, self::HOST);
    }
}
