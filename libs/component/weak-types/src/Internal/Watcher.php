<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Internal;

/**
 * Holds the reference and calls its release callbacks
 * when the watcher is destroyed.
 *
 * @template TReference of object
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\WeakType
 */
final class Watcher
{
    /**
     * @var non-empty-list<\Closure(TReference):void>
     */
    private array $callbacks;

    /**
     * @param \Closure(TReference):void $callback
     */
    public function __construct(
        /**
         * @var TReference
         */
        public readonly object $reference,
        \Closure $callback,
    ) {
        $this->callbacks = [$callback];
    }

    /**
     * @param \Closure(TReference):void $callback
     */
    public function add(\Closure $callback): void
    {
        $this->callbacks[] = $callback;
    }

    public function __destruct()
    {
        $error = null;

        // A failed callback must not prevent the others from releasing
        // their resources, so the first error is thrown after all of them
        foreach ($this->callbacks as $callback) {
            try {
                $callback($this->reference);
            } catch (\Throwable $e) {
                $error ??= $e;
            }
        }

        if ($error !== null) {
            throw $error;
        }
    }
}
