<?php

declare(strict_types=1);

namespace Boson\Component\WeakType;

use Boson\Component\WeakType\Internal\Watcher;

/**
 * The map, which does not keep the keys alive: A value is released when
 * its key is detached or collected by the GC, the value is replaced by
 * another one, or the map itself is destroyed.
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
 * Note: In case of the value refers to its key, the key without other
 *       references is released by the cycle collector (automatically or
 *       by the {@see \gc_collect_cycles()}), not right after the last
 *       reference is removed. The cycle collector calls the release
 *       callbacks at an arbitrary point of the program, so a callback
 *       should not rely on the state of the code executed at this moment.
 *
 * @template TKey of object = object
 * @template TValue of object = object
 *
 * @template-implements \IteratorAggregate<TKey, TValue>
 * @template-implements ObservableMapInterface<TKey, TValue>
 */
final readonly class ObservableWeakMap implements
    ObservableMapInterface,
    \IteratorAggregate
{
    /**
     * @var \WeakMap<TKey, Watcher<TValue>>
     */
    private \WeakMap $watchers;

    public function __construct()
    {
        $this->watchers = new \WeakMap();
    }

    public function watch(object $key, object $value, \Closure $onRelease): object
    {
        // Replacing the watcher releases the previous value
        if ($this->find($key) !== $value) {
            $this->watchers[$key] = new Watcher($value);
        }

        $this->watchers[$key]->add($onRelease);

        return $key;
    }

    public function find(object $key): ?object
    {
        if (!isset($this->watchers[$key])) {
            return null;
        }

        return $this->watchers[$key]->reference;
    }

    public function has(object $key): bool
    {
        return isset($this->watchers[$key]);
    }

    public function detach(object $key): void
    {
        unset($this->watchers[$key]);
    }

    public function clear(): void
    {
        foreach ($this as $key => $_) {
            $this->detach($key);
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

    public function count(): int
    {
        return $this->watchers->count();
    }
}
