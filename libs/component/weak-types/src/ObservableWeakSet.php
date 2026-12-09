<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Internal\Watcher;

/**
 * The set, which does not keep the objects alive: An object is released
 * when it is detached, collected by the GC, or the set itself is destroyed.
 *
 * ```
 * $set = new ObservableWeakSet();
 *
 * $set->watch($window, function (Window $window): void {
 *     echo 'The window has been released';
 * });
 *
 * unset($window);       // nothing, see the note below
 * \gc_collect_cycles(); // "The window has been released"
 * ```
 *
 * Note: Since the release callback receives the object, the set refers
 *       to the object until the release. So the object without other
 *       references is released by the cycle collector (automatically or
 *       by the {@see \gc_collect_cycles()}), not right after the last
 *       reference is removed. Until then, the object is still counted
 *       and iterated.
 *
 * Note: The cycle collector calls the release callbacks at an arbitrary
 *       point of the program, so a callback should not rely on the state
 *       of the code executed at this moment.
 *
 * @template TEntry of object = object
 *
 * @template-implements \IteratorAggregate<int, TEntry>
 * @template-implements ObservableSetInterface<TEntry>
 */
final readonly class ObservableWeakSet implements
    ObservableSetInterface,
    \IteratorAggregate
{
    /**
     * @var \WeakMap<TEntry, Watcher<TEntry>>
     */
    private \WeakMap $watchers;

    public function __construct()
    {
        $this->watchers = new \WeakMap();
    }

    public function watch(object $entry, \Closure $onRelease): object
    {
        if (!isset($this->watchers[$entry])) {
            $this->watchers[$entry] = new Watcher($entry);
        }

        $this->watchers[$entry]->add($onRelease);

        return $entry;
    }

    public function has(object $entry): bool
    {
        return isset($this->watchers[$entry]);
    }

    public function detach(object $entry): void
    {
        unset($this->watchers[$entry]);
    }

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
        foreach ($this->watchers as $entry => $_) {
            $entries[] = $entry;
        }

        return new \ArrayIterator($entries);
    }

    public function count(): int
    {
        return $this->watchers->count();
    }
}
