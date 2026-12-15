<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Component\Query;

use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Query\QueryPrinterInterface;
use Boson\Component\Uri\Factory\Exception\InvalidUriComponentException;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;

/**
 * Creates the query from the "name=value" pairs, where the repeated
 * names are kept in their order.
 *
 * ```
 * $query = $factory->createQueryFromString('a=1&b=2&a=3&debug');
 *
 * assert($query->getAsArray('a') === ['1', '3']);
 * assert($query->get('debug') === null);
 * ```
 *
 * Note: There is no special notation, so the brackets
 *       are a part of the name.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Uri\Factory
 */
abstract readonly class RepeatedNameQueryFactory implements UriQueryFactoryInterface
{
    public function __construct(
        /**
         * The printer of the created queries.
         */
        private QueryPrinterInterface $printer,
    ) {}

    /**
     * @throws InvalidUriComponentException in case of the query contains
     *         the fragment delimiter ("#")
     */
    final public function createQueryFromString(\Stringable|string $query): Query
    {
        $query = (string) $query;

        if (\str_contains($query, '#')) {
            throw InvalidUriComponentException::becauseQueryContainsDelimiter('#');
        }

        return new Query($this->parse($query), $this->printer);
    }

    /**
     * @return \Generator<string, string|null>
     */
    private function parse(string $query): \Generator
    {
        foreach (\explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }

            $parts = \explode('=', $pair, 2);
            $value = null;

            // A parameter without the "=" has no value
            if (isset($parts[1])) {
                $value = $this->decode($parts[1]);
            }

            yield $this->decode($parts[0]) => $value;
        }
    }

    /**
     * Decodes the (encoded) name or value of the parameter.
     */
    abstract protected function decode(string $nameOrValue): string;
}
