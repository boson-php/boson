<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component;

use Boson\Contracts\Http\Exception\InvalidComponentArgumentExceptionInterface;

/**
 * A read-only collection of the HTTP headers and their values.
 *
 * A header name is case-insensitive: It is accepted in any case
 * and is provided in lowercase.
 *
 * A header value is a single header field line, as it was received or set.
 * The collection does NOT split the value by commas and does NOT combine
 * several lines into one value:
 *
 * ```
 * // accept: text/html, application/json
 *
 * assert($headers->all('accept') === ['text/html, application/json']);
 * ```
 *
 * A header value is a string in the first place: It is either a string
 * or an object, whose string representation is ALWAYS the header field
 * line, while the object itself may provide the decoded value:
 *
 * ```
 * // content-type: text/html; charset=utf-8
 *
 * $type = $headers->first('content-type');
 *
 * assert((string) $type === 'text/html; charset=utf-8');
 * ```
 *
 * Decoding of a header value (e.g. into a list of media types or into
 * a cookie object) is NOT a responsibility of this collection.
 *
 * Each header may contain several values, so when iterating over the
 * collection, the same header name is provided once per each of its values.
 *
 * ```
 * foreach ($headers as $name => $value) {
 *     echo $name . ': ' . $value . "\n";
 * }
 *
 * // set-cookie: a=1
 * // set-cookie: b=2
 * // content-type: text/html
 * ```
 *
 * @link https://httpwg.org/specs/rfc9110.html#header.fields
 *
 * @template-extends \Traversable<non-empty-lowercase-string, string|\Stringable>
 */
interface HeadersInterface extends \Traversable, \Countable
{
    /**
     * Returns the first value of the header by its name or the default one.
     *
     * The method returns {@see null} in case of the header is not defined
     * and the default value is not passed.
     *
     * @param non-empty-string $name case-insensitive header name
     *
     * @return ($default is null ? string|\Stringable|null : string|\Stringable)
     * @throws InvalidComponentArgumentExceptionInterface in case of
     *         the header name is not valid
     */
    public function first(string $name, string|\Stringable|null $default = null): string|\Stringable|null;

    /**
     * Returns all the values of the header by its name.
     *
     * The method returns an empty list in case of the header is not defined.
     *
     * @param non-empty-string $name case-insensitive header name
     *
     * @return list<string|\Stringable>
     * @throws InvalidComponentArgumentExceptionInterface in case of
     *         the header name is not valid
     */
    public function all(string $name): array;

    /**
     * Returns {@see true} in case of the header is defined.
     *
     * An invalid header name is never defined, so the method
     * returns {@see false} for it instead of throwing an exception.
     *
     * @param string $name case-insensitive header name
     */
    public function has(string $name): bool;

    /**
     * Returns {@see true} in case of the header contains
     * the given (case-sensitive) value.
     *
     * An invalid header name or value is never defined, so the method
     * returns {@see false} for it instead of throwing an exception.
     *
     * @param string $name case-insensitive header name
     * @param string $value case-sensitive header value
     */
    public function contains(string $name, string $value): bool;

    /**
     * Returns all the headers as an array, where a key is a header
     * name and a value is a list of all the values of this header.
     *
     * The array contains the primitives only: A value provided as an
     * object is returned as its string representation.
     *
     * Note: The keys of the resulting array are NOT always strings, since
     *       PHP casts integer-like array keys (for example, the `123`
     *       header name) to an {@see int}.
     *
     * @return array<int|non-empty-lowercase-string, list<string>>
     */
    public function toArray(): array;

    /**
     * Returns the number of the header values, i.e. the number of the
     * pairs provided by the iteration over the collection.
     *
     * ```
     * // set-cookie: a=1
     * // set-cookie: b=2
     * // content-type: text/html
     *
     * assert(count($headers) === 3);
     * assert(count($headers) === iterator_count($headers));
     * ```
     *
     * @return int<0, max>
     */
    public function count(): int;
}
