<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Component\Uri\Internal\Printer;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Prints the query as the "name=value" pairs, where a list of values
 * is the repeated name and a parameter without a value is a name only.
 *
 * ```
 * echo $printer->print(new Query(['a' => '1', 'tags' => ['x', 'y'], 'debug' => null])); // "a=1&tags=x&tags=y&debug"
 * ```
 *
 * Note: A nested map cannot be expressed by this notation.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri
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
