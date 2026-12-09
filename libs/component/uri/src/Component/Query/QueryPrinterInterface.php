<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Prints the (encoded) string representation of the query, i.e. defines
 * the notation of the arrays (and of the repeated names) and how the
 * (decoded) names and values are percent-encoded.
 *
 * Note: Any implementation of the {@see QueryInterface} can be printed,
 *       not only the one which contains the printer.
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
