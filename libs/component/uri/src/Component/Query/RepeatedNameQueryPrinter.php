<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Prints the "name=value" pairs of the query in their order, where a list
 * of values is printed as the repeated name (without any brackets) and
 * a parameter without a value is printed as a name only. The subclass
 * defines how a name and a value are percent-encoded.
 *
 * ```
 * $query = new Query((function () {
 *     yield 'a' => '1';
 *     yield 'tags' => ['x', 'y'];
 *     yield 'debug' => null;
 *     yield 'a' => '3';
 * })());
 *
 * echo $printer->print($query); // "a=1&tags=x&tags=y&debug&a=3"
 * ```
 *
 * Note: The notation cannot express a nested map or a list with keys,
 *       so such value cannot be printed.
 *
 * ```
 * echo $printer->print(new Query(['user' => ['name' => 'x']])); // InvalidQueryException
 * ```
 *
 * @api
 */
abstract readonly class RepeatedNameQueryPrinter extends Printer implements QueryPrinterInterface
{
    final public function print(QueryInterface $query): string
    {
        $result = [];

        foreach ($query as $name => $value) {
            if (!\is_array($value)) {
                $result[] = $this->printParameter($name, $value);

                continue;
            }

            if (!\array_is_list($value)) {
                throw InvalidQueryException::becauseValueCannotBePrinted($name);
            }

            foreach ($value as $item) {
                if (!\is_string($item) && $item !== null) {
                    throw InvalidQueryException::becauseValueCannotBePrinted($name);
                }

                $result[] = $this->printParameter($name, $item);
            }
        }

        return \implode('&', $result);
    }

    private function printParameter(string $name, ?string $value): string
    {
        if ($value === null) {
            return $this->printValue($name);
        }

        return $this->printValue($name) . '=' . $this->printValue($value);
    }

    /**
     * Percent-encodes the (decoded) name or value of the parameter.
     */
    abstract protected function printValue(string $nameOrValue): string;
}
