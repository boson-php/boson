<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Component\Query;

use Boson\Component\Uri\Component\Query\FormUrlEncodedQueryPrinter;
use Boson\Component\Uri\Component\Query\QueryPrinterInterface;

/**
 * Creates the query from the "application/x-www-form-urlencoded" data,
 * the same way a submitted form is parsed (the "+" is a space).
 *
 * ```
 * $query = new FormUrlEncodedQueryFactory()->createQueryFromString('q=a+b%2Bc&tags[]=x');
 *
 * assert($query->get('q') === 'a b+c');
 * assert($query->get('tags[]') === 'x');
 * ```
 *
 * Note: A parameter without a value (like "?debug") is {@see null},
 *       not an empty string.
 *
 * @link https://url.spec.whatwg.org/#concept-urlencoded-parser
 *
 * @api
 */
final readonly class FormUrlEncodedQueryFactory extends RepeatedNameQueryFactory
{
    public function __construct(QueryPrinterInterface $printer = new FormUrlEncodedQueryPrinter())
    {
        parent::__construct($printer);
    }

    protected function decode(string $nameOrValue): string
    {
        // The "urldecode()" decodes the "+" as a space
        return \urldecode($nameOrValue);
    }
}
