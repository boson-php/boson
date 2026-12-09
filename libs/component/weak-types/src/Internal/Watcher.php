<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Internal;

/**
 * Calls the release callbacks of the reference on destruction, i.e. when
 * the collection releases the watcher (and the reference with it).
 *
 * @template TReference of object
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\WeakType
 */
final class Watcher
{
    /**
     * @var list<\Closure(TReference):void>
     */
    private array $callbacks = [];

    public function __construct(
        /**
         * @var TReference
         */
        public readonly object $reference,
    ) {}

    /**
     * @param \Closure(TReference):void $callback
     */
    public function add(\Closure $callback): void
    {
        $this->callbacks[] = $callback;
    }

    public function __destruct()
    {
        foreach ($this->callbacks as $callback) {
            $callback($this->reference);
        }
    }
}
