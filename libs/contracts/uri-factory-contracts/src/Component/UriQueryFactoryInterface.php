<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory\Component;

use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Provides an interface to create {@see QueryInterface} instances.
 */
interface UriQueryFactoryInterface
{
    /**
     * Creates a new {@see QueryInterface} instance from passed
     * {@see string} or {@see \Stringable} argument.
     *
     * The argument is a string representation of the query, i.e. the same
     * (encoded) value that the {@see QueryInterface::toString()} returns.
     * It does NOT include the leading question mark ("?") delimiter.
     *
     * ```
     * $query = $factory->createQueryFromString('key=hello%20world&foo=bar');
     *
     * assert(count($query) === 2);
     * assert($query->get('key') === 'hello world');
     * ```
     *
     * @throws InvalidUriComponentExceptionInterface in case of invalid query
     *         argument is passed
     */
    public function createQueryFromString(\Stringable|string $query): QueryInterface;
}
