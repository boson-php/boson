<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Internal\Watcher;

/**
 * The set of objects, which does not keep them alive and notifies about
 * the release of each of them.
 *
 * An object is released when it leaves the set: It is detached, collected
 * by the GC, or the set itself is destroyed. The release callback receives
 * the released object.
 *
 * ```
 * $set = new ObservableWeakSet();
 *
 * $set->watch($window, function (Window $window): void {
 *     echo 'The window has been released';
 * });
 *
 * $set->detach($window); // "The window has been released"
 * ```
 *
 * The iteration goes over the snapshot of the set, so an object can be
 * detached while iterating.
 *
 * ```
 * foreach ($set as $window) {
 *     $set->detach($window);
 * }
 *
 * assert(count($set) === 0);
 * ```
 *
 * Note: Since the release callback receives the object, the set refers
 *       to the object until the release. So the object without other
 *       references is released by the cycle collector (automatically or
 *       by the {@see \gc_collect_cycles()}), not right after the last
 *       reference is removed. Until then, the object is still counted
 *       and iterated.
 *
 * ```
 * unset($window);       // nothing
 * \gc_collect_cycles(); // "The window has been released"
 * ```
 *
 * Note: The cycle collector runs at an arbitrary point of the program (or
 *       even at its end only), so a callback should not rely on the state
 *       of the code executed at this moment. A callback should not keep
 *       the released object, otherwise it stays in the set without the
 *       release callbacks.
 *
 * @template TEntry of object = object
 *
 * @template-implements \IteratorAggregate<int, TEntry>
 */
final readonly class ObservableWeakSet implements
    \IteratorAggregate,
    \Countable
{
    /**
     * @var \WeakMap<TEntry, Watcher<TEntry>>
     */
    private \WeakMap $watchers;

    public function __construct()
    {
        $this->watchers = new \WeakMap();
    }

    /**
     * Adds the object to the set and registers the callback, which is
     * called on the release of the object.
     *
     * Watching an object which is already in the set registers one more
     * callback, all of them are called on the release.
     *
     * A failed callback does not prevent the other ones, the first error
     * is thrown after all of them, while the rest errors are lost. So the
     * callback should not throw.
     *
     * @api
     *
     * @param TEntry $entry
     * @param \Closure(TEntry):void $onRelease
     *
     * @return TEntry the passed object
     */
    public function watch(object $entry, \Closure $onRelease): object
    {
        if (isset($this->watchers[$entry])) {
            $this->watchers[$entry]->add($onRelease);

            return $entry;
        }

        $this->watchers[$entry] = new Watcher($entry, $onRelease);

        return $entry;
    }

    /**
     * Checks whether the object is in the set.
     *
     * @api
     *
     * @param TEntry $entry
     */
    public function has(object $entry): bool
    {
        return isset($this->watchers[$entry]);
    }

    /**
     * Removes the object from the set, which releases it: The release
     * callbacks of the object are called.
     *
     * Does nothing in case of the object is not in the set.
     *
     * @api
     *
     * @param TEntry $entry
     */
    public function detach(object $entry): void
    {
        unset($this->watchers[$entry]);
    }

    /**
     * Removes all objects from the set, which releases them: The release
     * callbacks of each object are called.
     *
     * @api
     */
    public function clear(): void
    {
        $error = null;

        // A failed release must not prevent the others,
        // so the first error is thrown after all of them
        foreach ($this as $entry) {
            try {
                $this->detach($entry);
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

        // A snapshot, since detaching the current object while
        // iterating the map itself skips the next one
        foreach ($this->watchers as $entry => $_) {
            $entries[] = $entry;
        }

        return new \ArrayIterator($entries);
    }

    /**
     * Returns the number of objects in the set.
     *
     * @return int<0, max>
     */
    public function count(): int
    {
        return $this->watchers->count();
    }
}
