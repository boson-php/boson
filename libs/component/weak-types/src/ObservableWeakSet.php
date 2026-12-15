<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Internal\Watcher;

/**
 * The set of objects, which does not keep them alive and notifies about
 * the release of each of them.
 *
 * An object is released when it is detached, collected by the GC, or
 * the set itself is destroyed.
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
 * Note: An object without other references is released by the cycle
 *       collector, not right after the last reference is removed.
 *
 * Note: A callback should not keep the released object and should not
 *       rely on the moment it is called at.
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
     * An object can be watched several times, all its callbacks are called.
     *
     * Note: A callback should not throw. The first error is thrown after
     *       all the callbacks, the rest errors are lost.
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
     * Removes the object from the set, which releases it.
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
     * Removes all objects from the set, which releases them.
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
     * @return int<0, max>
     */
    public function count(): int
    {
        return $this->watchers->count();
    }
}
