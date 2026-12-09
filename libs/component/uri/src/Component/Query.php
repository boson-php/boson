<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Component\Uri\Internal\PercentEncoder;
use Boson\Contracts\Uri\Component\QueryInterface;

/**
 * Implementation of the query component of the URI.
 *
 * The query is a map of (decoded) parameter names to their values, where
 * a value is a string, a nested map (list) or {@see null} for a parameter
 * without a value.
 *
 * ```
 * $query = new Query([
 *     'page' => '2',
 *     'debug' => null,
 *     'tags' => ['a', 'b'],
 * ]);
 *
 * echo $query; // "page=2&debug&tags%5B0%5D=a&tags%5B1%5D=b"
 * ```
 *
 * The values are provided decoded, while the string representation
 * is encoded.
 *
 * ```
 * $query = new Query(['q' => 'hello world']);
 *
 * assert($query->get('q') === 'hello world');
 * assert((string) $query === 'q=hello%20world');
 * ```
 *
 * @template-implements \IteratorAggregate<string, string|null|array<array-key, mixed>>
 */
final readonly class Query implements
    QueryInterface,
    \IteratorAggregate,
    \JsonSerializable
{
    /**
     * Creates the query from the map of (decoded) parameters.
     *
     * ```
     * echo new Query(['page' => '2']);  // "page=2"
     * echo new Query(['debug' => null]); // "debug"
     * echo new Query(['page' => '']);   // "page="
     * echo new Query();                 // ""
     * ```
     *
     * A value (including a nested one) must be a string, an array
     * or {@see null}, so the numbers must be passed as strings.
     *
     * ```
     * new Query(['page' => 2]); // InvalidQueryException
     * ```
     *
     * @throws InvalidQueryException in case of a value is not a string,
     *         an array or {@see null}
     */
    public function __construct(
        /**
         * The list of (decoded) query parameters.
         *
         * @var array<array-key, string|array<array-key, string|array<array-key, mixed>|null>|null>
         */
        private array $parameters = [],
    ) {
        // The value type is NOT checked by PHP itself, while the wrong
        // one (e.g. an int) is lost by the encoding and breaks the getters
        self::assertValuesValid($parameters);
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @throws InvalidQueryException
     */
    private static function assertValuesValid(array $parameters, string $prefix = ''): void
    {
        foreach ($parameters as $name => $value) {
            $name = $prefix === '' ? (string) $name : $prefix . '[' . $name . ']';

            if (\is_array($value)) {
                self::assertValuesValid($value, $name);
            } elseif ($value !== null && !\is_string($value)) {
                throw InvalidQueryException::becauseValueIsInvalid($name, $value);
            }
        }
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
     */
    public static function from(QueryInterface $query): self
    {
        if ($query instanceof self) {
            return $query;
        }

        return new self($query->toArray());
    }

    /**
     * Checks whether the query contains the parameter with the given
     * (decoded) name, including a parameter without a value.
     *
     * ```
     * $query = new Query(['page' => '2', 'debug' => null]);
     *
     * assert($query->has('page') === true);
     * assert($query->has('debug') === true);
     * assert($query->has('limit') === false);
     * ```
     */
    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->parameters);
    }

    /**
     * Returns the (decoded) string value of the parameter.
     *
     * The default value is returned in case of the parameter is missing
     * or its value is not a string (a nested map).
     *
     * ```
     * $query = new Query(['page' => '2', 'debug' => null, 'tags' => ['a']]);
     *
     * assert($query->get('page') === '2');
     * assert($query->get('limit') === null);
     * assert($query->get('limit', '10') === '10');
     * assert($query->get('tags', 'none') === 'none');
     * ```
     *
     * Note: A parameter without a value (e.g. "?debug") is {@see null},
     *       even if the default value is passed.
     *
     * ```
     * assert($query->get('debug', 'none') === null);
     * ```
     */
    public function get(string $name, ?string $default = null): ?string
    {
        if (!\array_key_exists($name, $this->parameters)) {
            return $default;
        }

        $value = $this->parameters[$name];

        return \is_array($value) ? $default : $value;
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
     * Returns the value of the parameter as a (decoded) nested map.
     *
     * The default value is returned in case of the parameter is missing
     * or its value is not a nested map.
     *
     * ```
     * $query = new Query(['tags' => ['a', 'b'], 'page' => '2']);
     *
     * assert($query->getAsArray('tags') === ['a', 'b']);
     * assert($query->getAsArray('page') === []);
     * assert($query->getAsArray('limit', ['10']) === ['10']);
     * ```
     */
    public function getAsArray(string $name, array $default = []): array
    {
        $value = $this->parameters[$name] ?? null;

        return \is_array($value) ? $value : $default;
    }

    /**
     * Returns all the (decoded) parameters.
     *
     * ```
     * $query = new Query(['page' => '2', 'debug' => null]);
     *
     * assert($query->toArray() === ['page' => '2', 'debug' => null]);
     * ```
     */
    public function toArray(): array
    {
        return $this->parameters;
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
        return (\is_string($offset) || \is_int($offset)) && \array_key_exists($offset, $this->parameters);
    }

    /**
     * Returns the (decoded) value of the parameter, including
     * a nested map, or {@see null} in case of the parameter is missing.
     *
     * ```
     * $query = new Query(['page' => '2', 'tags' => ['a']]);
     *
     * assert($query['page'] === '2');
     * assert($query['tags'] === ['a']);
     * assert($query['limit'] === null);
     * ```
     */
    public function offsetGet(mixed $offset): string|array|null
    {
        return \is_string($offset) || \is_int($offset) ? $this->parameters[$offset] ?? null : null;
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

    /**
     * Returns an iterator over the (decoded) parameters, where
     * the key is ALWAYS a string.
     *
     * ```
     * foreach (new Query(['page' => '2', 0 => 'a']) as $name => $value) {
     *     var_dump($name); // string("page"), string("0")
     * }
     * ```
     */
    public function getIterator(): \Traversable
    {
        foreach ($this->parameters as $name => $value) {
            // PHP casts integer-like array keys to int, so the
            // name is cast back to a string, as the contract requires
            yield (string) $name => $value;
        }
    }

    /**
     * Returns the number of (top-level) parameters.
     *
     * ```
     * assert(count(new Query(['page' => '2', 'tags' => ['a', 'b']])) === 2);
     * assert(count(new Query()) === 0);
     * ```
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return \count($this->parameters);
    }

    /**
     * Checks whether the given value is a query with the same
     * parameters in the same order.
     *
     * ```
     * $query = new Query(['a' => '1', 'b' => '2']);
     *
     * assert($query->equals(new Query(['a' => '1', 'b' => '2'])) === true);
     * assert($query->equals(new Query(['b' => '2', 'a' => '1'])) === false);
     * assert($query->equals('a=1&b=2') === false);
     * ```
     */
    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof QueryInterface
                && $other->toArray() === $this->parameters);
    }

    /**
     * Returns the (encoded) string representation of the query.
     *
     * Unlike the {@see \http_build_query()}, a parameter without a value
     * is kept as a name only, and an empty nested map is omitted.
     *
     * ```
     * $query = new Query(['q' => 'a b', 'debug' => null, 'tags' => ['x'], 'empty' => []]);
     *
     * assert($query->toString() === 'q=a%20b&debug&tags%5B0%5D=x');
     * ```
     */
    public function toString(): string
    {
        $result = [];

        foreach ($this->parameters as $name => $value) {
            foreach (self::encodeParameter((string) $name, $value) as $pair) {
                $result[] = $pair;
            }
        }

        return \implode('&', $result);
    }

    /**
     * Encodes a parameter into a list of "name=value" pairs.
     *
     * @return iterable<array-key, string>
     */
    private static function encodeParameter(string $name, mixed $value): iterable
    {
        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                yield from self::encodeParameter($name . '[' . $key . ']', $item);
            }

            return;
        }

        if ($value === null) {
            yield PercentEncoder::queryParameter($name);

            return;
        }

        // The value is a string, since the values are checked
        // in the constructor
        yield PercentEncoder::queryParameter($name) . '='
            . PercentEncoder::queryParameter(\is_string($value) ? $value : '');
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
