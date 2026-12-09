<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

/**
 * A set of objects, which notifies about the release of each of them.
 *
 * An object is released when it leaves the set: It is detached, collected
 * by the GC (in case of the set does not keep it alive), or the set itself
 * is destroyed. The release callback receives the released object.
 *
 * ```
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
 * @template TEntry of object = object
 *
 * @template-extends \Traversable<int, TEntry>
 */
interface ObservableSetInterface extends \Countable, \Traversable
{
    /**
     * Adds the object to the set and registers the callback, which is
     * called on the release of the object.
     *
     * Watching an object which is already in the set registers one more
     * callback, all of them are called on the release.
     *
     * @param TEntry $entry
     * @param \Closure(TEntry):void $onRelease
     *
     * @return TEntry the passed object
     */
    public function watch(object $entry, \Closure $onRelease): object;

    /**
     * Checks whether the object is in the set.
     *
     * @param TEntry $entry
     */
    public function has(object $entry): bool;

    /**
     * Removes the object from the set, which releases it: The release
     * callbacks of the object are called.
     *
     * Does nothing in case of the object is not in the set.
     *
     * @param TEntry $entry
     */
    public function detach(object $entry): void;

    /**
     * Removes all objects from the set, which releases them: The release
     * callbacks of each object are called.
     */
    public function clear(): void;

    /**
     * Returns the number of objects in the set.
     *
     * @return int<0, max>
     */
    public function count(): int;
}
