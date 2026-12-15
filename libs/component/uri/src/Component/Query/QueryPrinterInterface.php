<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Prints the (encoded) string representation of the query.
 *
 * @api
 */
interface QueryPrinterInterface
{
    /**
     * @throws InvalidQueryException in case of the query contains a value
     *         which cannot be expressed by the notation of the printer
     */
    public function print(QueryInterface $query): string;
}
