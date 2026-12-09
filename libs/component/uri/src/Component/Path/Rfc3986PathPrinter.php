<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Path;

use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\Component\PathInterface;

/**
 * Prints the path with the minimal percent-encoding: The characters
 * allowed in a segment by the RFC 3986 ("@", ":" and the sub-delimiters)
 * are kept as is, since an encoded reserved character is NOT equivalent
 * to the character itself.
 *
 * ```
 * echo new Rfc3986PathPrinter()->print(new Path(['a b', 'c/d', 'x:y@z+'], true)); // "/a%20b/c%2Fd/x:y@z+"
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.3
 *
 * @api
 */
final readonly class Rfc3986PathPrinter extends Printer implements PathPrinterInterface
{
    /**
     * The reserved characters allowed by the "segment" rule (the
     * unreserved ones are never encoded).
     *
     * ```
     * segment = *pchar
     * pchar   = unreserved / pct-encoded / sub-delims / ":" / "@"
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array SEGMENT = ['!', '$', '&', "'", '(', ')', '*', '+', ',', ';', '=', ':', '@'];

    public function print(PathInterface $path): string
    {
        $segments = [];

        foreach ($path as $segment) {
            $segments[] = self::encode($segment, self::SEGMENT);
        }

        $result = \implode('/', $segments);

        if ($path->isAbsolute) {
            return '/' . $result;
        }

        return $result;
    }
}
