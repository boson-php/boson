<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Component\Query;

use Boson\Component\Uri\Component\Query\QueryPrinterInterface;
use Boson\Component\Uri\Component\Query\Rfc3986QueryPrinter;

/**
 * Creates the query by the RFC 3986 only, so the "+" is a literal plus.
 *
 * ```
 * $query = new Rfc3986QueryFactory()->createQueryFromString('q=a+b%20c&tags[]=x');
 *
 * assert($query->get('q') === 'a+b c');
 * assert($query->get('tags[]') === 'x');
 * ```
 *
 * @api
 */
final readonly class Rfc3986QueryFactory extends RepeatedNameQueryFactory
{
    public function __construct(QueryPrinterInterface $printer = new Rfc3986QueryPrinter())
    {
        parent::__construct($printer);
    }

    protected function decode(string $nameOrValue): string
    {
        return \rawurldecode($nameOrValue);
    }
}
