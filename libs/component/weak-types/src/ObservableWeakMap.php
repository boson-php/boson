<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Internal\Watcher;

/**
 * The map of objects to the values, which does not keep the keys alive
 * and notifies about the release of each value.
 *
 * A value is released when it leaves the map: Its key is detached or
 * collected by the GC, the value is replaced by another one, or the map
 * itself is destroyed. The release callback receives the released value.
 *
 * ```
 * $map = new ObservableWeakMap();
 *
 * $map->watch($closure, $memory, function (CData $memory): void {
 *     \FFI::free($memory);
 * });
 *
 * unset($closure); // the memory is freed
 * ```
 *
 * The iteration goes over the snapshot of the map, so a key can be
 * detached while iterating.
 *
 * Note: In case of the value or the release callback (by the `use` or the
 *       `$this`) refers to the key, the key without other references is
 *       released by the cycle collector, not right after the last reference
 *       is removed. The cycle collector runs at an arbitrary point of the
 *       program (or even at its end only), so the value for the cleanup
 *       should not refer to the key.
 *
 * @template TKey of object = object
 * @template TValue of object = object
 *
 * @template-implements \IteratorAggregate<TKey, TValue>
 */
final readonly class ObservableWeakMap implements
    \IteratorAggregate,
    \Countable
{
    /**
     * @var \WeakMap<TKey, Watcher<TValue>>
     */
    private \WeakMap $watchers;

    public function __construct()
    {
        $this->watchers = new \WeakMap();
    }

    /**
     * Associates the value with the key and registers the callback, which
     * is called on the release of the value.
     *
     * Watching the same value of the key once more registers one more
     * callback, all of them are called on the release. Watching another
     * value of the key releases the previous one.
     *
     * A failed callback does not prevent the other ones, the first error
     * is thrown after all of them, while the rest errors are lost. So the
     * callback should not throw.
     *
     * @api
     *
     * @param TKey $key
     * @param TValue $value
     * @param \Closure(TValue):void $onRelease
     *
     * @return TKey the passed key
     */
    public function watch(object $key, object $value, \Closure $onRelease): object
    {
        if ($this->find($key) === $value) {
            $this->watchers[$key]->add($onRelease);

            return $key;
        }

        // The replacement releases the previous value, which may fail,
        // so the new value is watched completely before it
        $this->watchers[$key] = new Watcher($value, $onRelease);

        return $key;
    }

    /**
     * Returns the value associated with the key, or {@see null} in case
     * of the key is not in the map.
     *
     * @api
     *
     * @param TKey $key
     *
     * @return TValue|null
     */
    public function find(object $key): ?object
    {
        if (!isset($this->watchers[$key])) {
            return null;
        }

        return $this->watchers[$key]->reference;
    }

    /**
     * Checks whether the key is in the map.
     *
     * @api
     *
     * @param TKey $key
     */
    public function has(object $key): bool
    {
        return isset($this->watchers[$key]);
    }

    /**
     * Removes the key from the map, which releases its value: The release
     * callbacks of the value are called.
     *
     * Does nothing in case of the key is not in the map.
     *
     * @api
     *
     * @param TKey $key
     */
    public function detach(object $key): void
    {
        unset($this->watchers[$key]);
    }

    /**
     * Removes all keys from the map, which releases their values: The
     * release callbacks of each value are called.
     *
     * @api
     */
    public function clear(): void
    {
        $error = null;

        // A failed release must not prevent the others,
        // so the first error is thrown after all of them
        foreach ($this as $key => $_) {
            try {
                $this->detach($key);
            } catch (\Throwable $e) {
                $error ??= $e;
            }
        }

        if ($error !== null) {
            throw $error;
        }
    }

    public function getIterator(): \Traversable
    {
        $entries = [];

        // A snapshot, since detaching the current key while
        // iterating the map itself skips the next one
        foreach ($this->watchers as $key => $watcher) {
            $entries[] = [$key, $watcher->reference];
        }

        foreach ($entries as [$key, $value]) {
            yield $key => $value;
        }
    }

    /**
     * Returns the number of keys in the map.
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return $this->watchers->count();
    }
}
