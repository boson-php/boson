<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

/**
 * The set of objects, which does not keep them alive: An object leaves
 * the set right after the last reference to it is removed.
 *
 * ```
 * $set = new WeakSet();
 *
 * $set->attach($window);
 *
 * assert($set->has($window));
 *
 * unset($window);
 *
 * assert(count($set) === 0);
 * ```
 *
 * The iteration goes over the snapshot of the set, so an object can be
 * detached while iterating.
 *
 * @template TEntry of object = object
 *
 * @template-implements \IteratorAggregate<int, TEntry>
 */
final readonly class WeakSet implements
    \IteratorAggregate,
    \Countable
{
    /**
     * @var \WeakMap<TEntry, true>
     */
    private \WeakMap $entries;

    public function __construct()
    {
        $this->entries = new \WeakMap();
    }

    /**
     * Adds the object to the set.
     *
     * @api
     *
     * @param TEntry $entry
     *
     * @return TEntry the passed object
     */
    public function attach(object $entry): object
    {
        $this->entries[$entry] = true;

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
        return isset($this->entries[$entry]);
    }

    /**
     * Removes the object from the set.
     *
     * Does nothing in case of the object is not in the set.
     *
     * @api
     *
     * @param TEntry $entry
     */
    public function detach(object $entry): void
    {
        unset($this->entries[$entry]);
    }

    /**
     * Removes all objects from the set.
     *
     * @api
     */
    public function clear(): void
    {
        foreach ($this as $entry) {
            $this->detach($entry);
        }
    }

    public function getIterator(): \Traversable
    {
        $entries = [];

        // A snapshot, since detaching the current object while
        // iterating the map itself skips the next one
        foreach ($this->entries as $entry => $_) {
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
        return $this->entries->count();
    }
}
