<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\Query\FormUrlEncodedQueryPrinter;
use Boson\Component\Uri\Component\Query\QueryPrinterInterface;
use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Implementation of the query component of the URI.
 *
 * ```
 * $query = new Query([
 *     'page' => '2',
 *     'debug' => null,
 *     'tags' => ['a', 'b'],
 * ]);
 *
 * echo $query; // "page=2&debug&tags=a&tags=b"
 * ```
 *
 * The query is an ordered list of the name-value pairs, where a value is
 * a string or {@see null}, so the same name may be repeated (e.g. the
 * "a=1&b=2&a=3"). The getters treat the repeated name as a single
 * parameter: The {@see get()} returns its last value, while the
 * {@see getAsArray()} returns all its values.
 *
 * ```
 * $query = new Query((function () {
 *     yield 'a' => '1';
 *     yield 'b' => '2';
 *     yield 'a' => '3';
 * })());
 *
 * assert($query->get('a') === '3');
 * assert($query->getAsArray('a') === ['1', '3']);
 * assert($query->toArray() === ['a' => ['1', '3'], 'b' => '2']);
 * ```
 *
 * @template-implements \IteratorAggregate<string, string|null>
 */
final readonly class Query implements
    QueryInterface,
    \IteratorAggregate,
    \JsonSerializable
{
    /**
     * The ordered list of the (decoded) parameters as the name-value pairs.
     *
     * @var list<array{string, string|null}>
     */
    private array $parameters;

    /**
     * The values by their names, where a repeated name is a list of its
     * values, i.e. the result of the {@see toArray()}.
     *
     * @var array<array-key, string|non-empty-list<string|null>|null>
     */
    private array $values;

    /**
     * Creates the query from the (decoded) parameters.
     *
     * ```
     * echo new Query(['page' => '2']);  // "page=2"
     * echo new Query(['debug' => null]); // "debug"
     * echo new Query(['page' => '']);   // "page="
     * echo new Query();                 // ""
     * ```
     *
     * A list of values is the repeated name, i.e. the same as the
     * parameters with the same name passed by a generator (the order
     * of the parameters is kept).
     *
     * ```
     * $query = new Query(['tags' => ['a', 'b']]);
     *
     * assert($query->equals(new Query((function () {
     *     yield 'tags' => 'a';
     *     yield 'tags' => 'b';
     * })())));
     * ```
     *
     * A name must be a string or an int, and a value must be a string,
     * {@see null} or a list of them, so the numbers must be passed as
     * strings, and a nested map cannot be passed.
     *
     * ```
     * new Query(['page' => 2]);               // InvalidQueryException
     * new Query(['user' => ['name' => 'x']]); // InvalidQueryException
     * ```
     *
     * A parameter without a name must have a value, since a parameter
     * without both a name and a value is an empty string, which cannot
     * be read back (e.g. the "a=1&&b=2").
     *
     * ```
     * echo new Query(['' => '']); // "="
     * new Query(['' => null]);    // InvalidQueryException
     * ```
     *
     * The printer defines the string representation, by default the query
     * is printed as a submitted form (a space is "+").
     *
     * ```
     * echo new Query(['q' => 'a b']);                          // "q=a+b"
     * echo new Query(['q' => 'a b'], new Rfc3986QueryPrinter()); // "q=a%20b"
     * ```
     *
     * @param iterable<mixed, string|list<string|null>|null> $parameters
     *
     * @throws InvalidQueryException in case of a name is not a string or
     *         an int, a value is not a string, {@see null} or a list of
     *         them, or a parameter has neither a name nor a value
     */
    public function __construct(
        iterable $parameters = [],
        private QueryPrinterInterface $printer = new FormUrlEncodedQueryPrinter(),
    ) {
        $this->parameters = self::formatParameters($parameters);
        $this->values = self::groupValues($this->parameters);
    }

    /**
     * Converts the parameters into the list of the name-value pairs, where
     * the name is ALWAYS a string, and a list of values is the repeated name.
     *
     * @param iterable<mixed, mixed> $parameters
     *
     * @return list<array{string, string|null}>
     * @throws InvalidQueryException in case of the parameter is invalid
     */
    private static function formatParameters(iterable $parameters): array
    {
        $result = [];

        foreach ($parameters as $name => $value) {
            if (!\is_string($name) && !\is_int($name)) {
                throw InvalidQueryException::becauseNameIsInvalid($name);
            }

            $name = (string) $name;

            foreach (self::formatValues($name, $value) as $item) {
                // The parameter without both a name and a value is an empty
                // string, which cannot be read back (e.g. "a=1&&b=2")
                if ($name === '' && $item === null) {
                    throw InvalidQueryException::becauseParameterIsEmpty();
                }

                $result[] = [$name, $item];
            }
        }

        return $result;
    }

    /**
     * The value type is NOT checked by PHP itself, while the wrong one
     * (e.g. an int) is lost by the encoding and breaks the getters.
     *
     * @return list<string|null>
     * @throws InvalidQueryException in case of the value is invalid
     */
    private static function formatValues(string $name, mixed $value): array
    {
        if ($value === null || \is_string($value)) {
            return [$value];
        }

        if (!\is_array($value) || !\array_is_list($value)) {
            throw InvalidQueryException::becauseValueIsInvalid($name, $value);
        }

        foreach ($value as $item) {
            if ($item !== null && !\is_string($item)) {
                throw InvalidQueryException::becauseValueIsInvalid($name, $item);
            }
        }

        /** @var list<string|null> */
        return $value;
    }

    /**
     * Groups the values by the names, where a repeated name is a list
     * of its values.
     *
     * @param list<array{string, string|null}> $parameters
     *
     * @return array<array-key, string|non-empty-list<string|null>|null>
     */
    private static function groupValues(array $parameters): array
    {
        $grouped = [];

        foreach ($parameters as [$name, $value]) {
            $grouped[$name][] = $value;
        }

        return \array_map(static fn(array $values): array|string|null
            => \count($values) === 1 ? $values[0] : $values, $grouped);
    }

    /**
     * Returns a query instance from another implementation
     * of the {@see QueryInterface}.
     *
     * The instance of this class is returned as is.
     *
     * ```
     * $query = Query::from($otherQuery);
     *
     * assert($query instanceof Query);
     * assert($query->equals($otherQuery));
     * ```
     *
     * @api
     *
     * @throws InvalidQueryException in case of the query contains a value
     *         which is not a string, {@see null} or a list of them
     */
    public static function from(QueryInterface $query): self
    {
        if ($query instanceof self) {
            return $query;
        }

        // The values of another implementation are checked by the
        // constructor, so a nested map is rejected
        /** @var iterable<string, string|list<string|null>|null> $query */
        return new self($query);
    }

    /**
     * Returns a copy of the query with the given printer.
     *
     * ```
     * $query = new Query(['q' => 'a b']);
     *
     * echo $query;                                         // "q=a+b"
     * echo $query->withPrinter(new Rfc3986QueryPrinter()); // "q=a%20b"
     * ```
     *
     * @api
     */
    public function withPrinter(QueryPrinterInterface $printer): self
    {
        return clone($this, ['printer' => $printer]);
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->values);
    }

    public function get(string $name, ?string $default = null): ?string
    {
        if (!\array_key_exists($name, $this->values)) {
            return $default;
        }

        $value = $this->values[$name];

        // The last value of the repeated name
        if (\is_array($value)) {
            return $value[\array_key_last($value)];
        }

        return $value;
    }

    /**
     * Returns the value of the parameter as an integer.
     *
     * The default value is returned in case of the parameter is missing
     * or its value is not an integer.
     *
     * ```
     * $query = new Query(['page' => '2', 'sort' => 'name']);
     *
     * assert($query->getAsInt('page') === 2);
     * assert($query->getAsInt('sort') === null);
     * assert($query->getAsInt('limit', 10) === 10);
     * ```
     *
     * The value is converted by the {@see \FILTER_VALIDATE_INT} rules,
     * so a value with leading zeros (except the "0" itself) is NOT
     * an integer.
     *
     * ```
     * $query = new Query(['page' => '05']);
     *
     * assert($query->getAsInt('page') === null);
     * ```
     */
    public function getAsInt(string $name, ?int $default = null): ?int
    {
        $result = \filter_var($this->get($name), \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE);

        return $result ?? $default;
    }

    /**
     * Returns the value of the parameter as a boolean.
     *
     * The values are converted by the {@see \FILTER_VALIDATE_BOOL} rules:
     * "1", "true", "on" and "yes" are {@see true}; "0", "false", "off",
     * "no" and an empty string are {@see false}. The default value is
     * returned in case of the parameter is missing, has no value
     * or its value is not a boolean.
     *
     * ```
     * $query = new Query(['a' => 'yes', 'b' => '0', 'c' => 'abc', 'd' => null]);
     *
     * assert($query->getAsBool('a') === true);
     * assert($query->getAsBool('b') === false);
     * assert($query->getAsBool('c') === null);
     * assert($query->getAsBool('d', true) === true);
     * ```
     */
    public function getAsBool(string $name, ?bool $default = null): ?bool
    {
        $value = $this->get($name);

        // Note: "filter_var(null, ...)" returns "false" instead of the
        // failure value, so the missing value is handled separately.
        if ($value === null) {
            return $default;
        }

        return \filter_var($value, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /**
     * The repeated name is a list of all its values, while a single
     * value is NOT a list.
     *
     * ```
     * $query = new Query(['a' => '1', 'b' => ['1', '2']]);
     *
     * assert($query->getAsArray('a') === []);
     * assert($query->getAsArray('b') === ['1', '2']);
     * ```
     */
    public function getAsArray(string $name, array $default = []): array
    {
        $value = $this->values[$name] ?? null;

        if (\is_array($value)) {
            return $value;
        }

        return $default;
    }

    public function toArray(): array
    {
        return $this->values;
    }

    /**
     * Checks whether the query contains the parameter with the given
     * name. The same as {@see has()}.
     *
     * ```
     * $query = new Query(['page' => '2']);
     *
     * assert(isset($query['page']) === true);
     * assert(isset($query['limit']) === false);
     * ```
     */
    public function offsetExists(mixed $offset): bool
    {
        return (\is_string($offset) || \is_int($offset))
            && \array_key_exists($offset, $this->values);
    }

    /**
     * Returns the (decoded) value of the parameter, including a list
     * of values of the repeated name, or {@see null} in case of the
     * parameter is missing. The same as the value of the {@see toArray()}.
     *
     * ```
     * $query = new Query(['page' => '2', 'tags' => ['a', 'b']]);
     *
     * assert($query['page'] === '2');
     * assert($query['tags'] === ['a', 'b']);
     * assert($query['limit'] === null);
     * ```
     */
    public function offsetGet(mixed $offset): string|array|null
    {
        if (!\is_string($offset) && !\is_int($offset)) {
            return null;
        }

        return $this->values[$offset] ?? null;
    }

    /**
     * The query is immutable, so the parameter cannot be changed.
     *
     * ```
     * $query['page'] = '2'; // BadMethodCallException
     * ```
     */
    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new \BadMethodCallException('Cannot modify value of immutable query ' . self::class);
    }

    /**
     * The query is immutable, so the parameter cannot be removed.
     *
     * ```
     * unset($query['page']); // BadMethodCallException
     * ```
     */
    #[\Deprecated('Data mutation in an immutable context is not allowed')]
    public function offsetUnset(mixed $offset): never
    {
        throw new \BadMethodCallException('Cannot remove value of immutable query ' . self::class);
    }

    public function getIterator(): \Traversable
    {
        foreach ($this->parameters as [$name, $value]) {
            yield $name => $value;
        }
    }

    public function count(): int
    {
        return \count($this->values);
    }

    /**
     * Checks whether the given value is a query with the same name-value
     * pairs in the same order, where a list of values is the repeated
     * name. The printer is NOT compared, since it defines the
     * representation only.
     *
     * ```
     * $query = new Query(['a' => '1', 'tags' => ['x', 'y']]);
     *
     * assert($query->equals(new Query(['a' => '1', 'tags' => ['x', 'y']], new Rfc3986QueryPrinter())) === true);
     * assert($query->equals(new Query(['tags' => ['x', 'y'], 'a' => '1'])) === false);
     * assert($query->equals('a=1&tags=x&tags=y') === false);
     * ```
     */
    public function equals(mixed $other): bool
    {
        if ($other === $this) {
            return true;
        }

        if (!$other instanceof QueryInterface) {
            return false;
        }

        try {
            return self::formatParameters($other) === $this->parameters;
        } catch (InvalidQueryException) {
            // Another implementation may contain a value which is not
            // supported by this one (e.g. a nested map)
            return false;
        }
    }

    /**
     * Returns the (encoded) string representation of the query, defined
     * by the printer.
     *
     * ```
     * $query = new Query(['q' => 'a b', 'debug' => null, 'tags' => ['x']]);
     *
     * assert($query->toString() === 'q=a+b&debug&tags=x');
     * ```
     */
    public function toString(): string
    {
        return $this->printer->print($this);
    }

    /**
     * Returns the (encoded) string representation of the query
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(new Query(['page' => '2'])); // "page=2"
     * ```
     */
    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
