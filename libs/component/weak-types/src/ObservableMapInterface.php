<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

/**
 * A map of objects to the values, which notifies about the release of
 * each value.
 *
 * A value is released when it leaves the map: Its key is detached or
 * collected by the GC (in case of the map does not keep it alive), the
 * value is replaced by another one, or the map itself is destroyed. The
 * release callback receives the released value.
 *
 * ```
 * $map->watch($closure, $memory, function (CData $memory): void {
 *     \FFI::free($memory);
 * });
 * ```
 *
 * The iteration goes over the snapshot of the map, so a key can be
 * detached while iterating.
 *
 * @template TKey of object = object
 * @template TValue of object = object
 *
 * @template-extends \Traversable<TKey, TValue>
 */
interface ObservableMapInterface extends \Countable, \Traversable
{
    /**
     * Associates the value with the key and registers the callback, which
     * is called on the release of the value.
     *
     * Watching the same value of the key once more registers one more
     * callback, all of them are called on the release. Watching another
     * value of the key releases the previous one.
     *
     * @param TKey $key
     * @param TValue $value
     * @param \Closure(TValue):void $onRelease
     *
     * @return TKey the passed key
     */
    public function watch(object $key, object $value, \Closure $onRelease): object;

    /**
     * Returns the value associated with the key, or {@see null} in case
     * of the key is not in the map.
     *
     * @param TKey $key
     *
     * @return TValue|null
     */
    public function find(object $key): ?object;

    /**
     * Checks whether the key is in the map.
     *
     * @param TKey $key
     */
    public function has(object $key): bool;

    /**
     * Removes the key from the map, which releases its value: The release
     * callbacks of the value are called.
     *
     * Does nothing in case of the key is not in the map.
     *
     * @param TKey $key
     */
    public function detach(object $key): void;

    /**
     * Removes all keys from the map, which releases their values: The
     * release callbacks of each value are called.
     */
    public function clear(): void;

    /**
     * Returns the number of keys in the map.
     *
     * @return int<0, max>
     */
    public function count(): int;
}
