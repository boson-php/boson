<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

/**
 * Prints the query by the RFC 3986 only: Only the delimiters of the
 * parameters ("&" and "=") and the characters not allowed in a query
 * are encoded, so the "+" is a literal plus.
 *
 * ```
 * $query = new Query(['q' => 'a+b c', 'debug' => null, 'tags' => ['x', 'y']]);
 *
 * echo new Rfc3986QueryPrinter()->print($query); // "q=a+b%20c&debug&tags=x&tags=y"
 * ```
 *
 * @api
 */
final readonly class Rfc3986QueryPrinter extends RepeatedNameQueryPrinter
{
    /**
     * The reserved characters allowed by the "query" rule (the unreserved
     * ones are never encoded), without the "&" and "=" (the delimiters
     * of the parameters).
     *
     * ```
     * query = *( pchar / "/" / "?" )
     * pchar = unreserved / pct-encoded / sub-delims / ":" / "@"
     * ```
     *
     * @var list<non-empty-string>
     */
    private const array PARAMETER = ['!', '$', "'", '(', ')', '*', '+', ',', ';', ':', '@', '/', '?'];

    protected function printValue(string $nameOrValue): string
    {
        return self::encode($nameOrValue, self::PARAMETER);
    }
}
