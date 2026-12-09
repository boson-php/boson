<?php

declare(strict_types=1);

namespace Boson\Component\Uri;

use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\UriInterface;

/**
 * Combines the components into the URI by the RFC 3986 rules: The
 * authority, the path and the query are printed by the printers of the
 * components, while the fragment is printed by this printer.
 *
 * ```
 * $uri = new Uri(
 *     scheme: Scheme::Https,
 *     authority: new Authority('example.com'),
 *     path: new Path(['a'], true),
 *     fragment: '/route?x=1',
 * );
 *
 * echo new Rfc3986UriPrinter()->print($uri); // "https://example.com/a#/route?x=1"
 * ```
 *
 * The fragment is printed with the minimal percent-encoding: The characters
 * allowed in a fragment are kept as is, since an encoded reserved character
 * is NOT equivalent to the character itself. So the "/", "?", ":", "@" and
 * the sub-delimiters are kept (e.g. the route of a frontend router).
 *
 * The first segment of a relative reference containing a colon would be
 * read as a scheme ("a:b" is the "a" scheme with the "b" path), so the
 * colons of this segment are encoded. The colons of other segments, and
 * of any segment of a URI with a scheme (e.g. "urn:isbn:0451"), are kept.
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
