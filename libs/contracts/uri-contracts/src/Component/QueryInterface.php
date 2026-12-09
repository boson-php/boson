<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

use Boson\Contracts\Uri\UriInterface;

/**
 * Represents the query component of an {@see UriInterface}.
 *
 * The query is an ordered sequence of named parameters, where the value
 * of each parameter is either a {@see string}, a {@see null} (a parameter
 * without a value) or an {@see array} of values. The same name may be
 * repeated (e.g. "a=1&b=2&a=3").
 *
 * The iteration yields each parameter (a name-value pair) in its order,
 * including the repeated names, where the name is ALWAYS a {@see string}.
 *
 * ```
 * // query = "a=1&b=2&a=3"
 *
 * foreach ($query as $name => $value) {
 *     // "a" => "1", "b" => "2", "a" => "3"
 * }
 * ```
 *
 * @link https://datatracker.ietf.org/doc/html/rfc3986#section-3.4
 * @link https://url.spec.whatwg.org/#concept-url-query
 *
 * @template-extends \Traversable<string, string|null|array<array-key, mixed>>
 * @template-extends \ArrayAccess<string, string|null|array<array-key, mixed>>
 */
interface QueryInterface extends
    UriComponentInterface,
    \Traversable,
    \ArrayAccess,
    \Countable
{
    /**
     * Returns {@see true} in case of passed key is defined in query
     * parameter or {@see false} instead.
     */
    public function has(string $name): bool;

    /**
     * Returns query value in case of value is defined and contains
     * {@see string} or {@see null}, otherwise returns `$default` value (in
     * case of value is NOT defined or contains an {@see array}).
     *
     * This behavior ensures fail-free serialization into a {@see string}.
     *
     * Note: To obtain an {@see array} value, please use ONLY the
     *       {@see QueryInterface::getAsArray()} method.
     */
    public function get(string $name, ?string $default = null): ?string;

    /**
     * Behavior is similar to the {@see get()} method.
     *
     * Returns an {@see int} if the URL/URI query parameter value is whole
     * {@see numeric}. Otherwise, returns the `$default` argument or {@see null}.
     */
    public function getAsInt(string $name, ?int $default = null): ?int;

    /**
     * Behavior is similar to the {@see get()} method.
     *
     * Returns a {@see bool} if the URL/URI query parameter value is whole
     * {@see scalar}. Otherwise, returns the `$default` argument or {@see null}.
     */
    public function getAsBool(string $name, ?bool $default = null): ?bool;

    /**
     * Behavior is similar to the {@see get()} method.
     *
     * Returns an {@see array} if the URL/URI query parameter value is an
     * {@see array}. Otherwise, returns the `$default` argument.
     *
     * @param array<array-key, string|array<array-key, mixed>|null> $default
     *
     * @return array<array-key, string|array<array-key, mixed>|null>
     */
    public function getAsArray(string $name, array $default = []): array;

    /**
     * Returns all query parameters as an array.
     *
     * Note: The keys of the resulting array are NOT always strings, since
     *       PHP casts integer-like array keys (e.g. the name of
     *       the "?42=value" parameter) to an {@see int}.
     *
     * @return array<array-key, string|array<array-key, string|array<array-key, mixed>|null>|null>
     */
    public function toArray(): array;

    /**
     * Returns the number of the distinct parameter names, i.e. the same
     * as the number of the {@see toArray()} elements. A repeated name is
     * counted once, so the result may be less than the number of the
     * iterated parameters.
     *
     * ```
     * // query = "a=1&b=2&a=3"
     *
     * assert(count($query) === 2);
     * ```
     *
     * @return int<0, max>
     */
    public function count(): int;
}
