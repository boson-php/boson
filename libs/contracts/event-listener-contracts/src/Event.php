<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener;

use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Base class of an event: A notification about an action that has
 * ALREADY been performed by the {@see $subject}, for example `PathChanged`.
 *
 * An action that is not performed yet is an {@see Intention}.
 *
 * @template-covariant TSubject of object
 */
abstract class Event implements StoppableEventInterface, \Stringable
{
    /**
     * Gets the propagation status of the event, the same value as the
     * {@see isPropagationStopped()} method returns.
     */
    public private(set) bool $isPropagationStopped = false;

    /**
     * Gets the time the event was created at, in nanoseconds.
     *
     * Note: The value is a monotonic timer (see {@see \hrtime()}), NOT
     *       a Unix timestamp: It is suitable to measure and to compare
     *       the time between events within the same process only.
     *
     * @var int<0, max>
     */
    public readonly int $time;

    /**
     * @param TSubject $subject
     * @param int<0, max>|null $time the time the event was created at,
     *        the current {@see \hrtime()} value by default
     */
    public function __construct(
        /**
         * Gets the object that sent the event.
         *
         * @var TSubject
         */
        public readonly object $subject,
        ?int $time = null,
    ) {
        $this->time = $time ?? \hrtime(true);
    }

    public function isPropagationStopped(): bool
    {
        return $this->isPropagationStopped;
    }

    /**
     * Stops the propagation of the event: The event listeners that
     * have not been called yet will NOT be called.
     */
    public function stopPropagation(): void
    {
        $this->isPropagationStopped = true;
    }

    /**
     * Returns the class name of the event (for debugging purposes).
     *
     * @return class-string<static>
     */
    public function __toString(): string
    {
        return static::class;
    }
}
