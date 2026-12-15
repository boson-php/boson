<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\UriInterface;

/**
 * Prints the URI by the RFC 3986 rules with the minimal percent-encoding.
 *
 * ```
 * echo new Rfc3986UriPrinter()->print($uri); // "https://example.com/a#/route?x=1"
 * ```
 *
 * Note: A colon in the first segment of a relative reference is encoded,
 *       otherwise the segment would be read as a scheme.
 *
 * ```
 * echo new Rfc3986UriPrinter()->print(new Uri(path: new Path(['a:b', 'c:d']))); // "a%3Ab/c:d"
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-5.3
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-4.2
 *
 * @api
 */
final readonly class Rfc3986UriPrinter extends Printer implements UriPrinterInterface
{
    /**
     * The reserved characters allowed by the "fragment" rule (the
     * unreserved ones are never encoded).
     *
     * ```
     * fragment = *( pchar / "/" / "?" )
     * pchar    = unreserved / pct-encoded / sub-delims / ":" / "@"
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array FRAGMENT = ['!', '$', '&', "'", '(', ')', '*', '+', ',', ';', '=', ':', '@', '/', '?'];

    public function print(UriInterface $uri): string
    {
        $result = '';

        if ($uri->scheme !== null) {
            $result .= $uri->scheme->toString() . ':';
        }

        if ($uri->authority !== null) {
            $result .= '//' . $uri->authority->toString();
        }

        $path = $uri->path->toString();

        if ($uri->scheme === null && $uri->authority === null) {
            $path = self::escapeSchemeLikePath($path);
        }

        $result .= $path;

        if ($uri->query !== null) {
            $result .= '?' . $uri->query->toString();
        }

        if ($uri->fragment !== null) {
            $result .= '#' . self::encode($uri->fragment, self::FRAGMENT);
        }

        return $result;
    }

    private static function escapeSchemeLikePath(string $path): string
    {
        $parts = \explode('/', $path, 2);
        $parts[0] = \str_replace(':', '%3A', $parts[0]);

        return \implode('/', $parts);
    }
}
