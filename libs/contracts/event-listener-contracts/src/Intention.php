<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener;

/**
 * Base class of an intention: A notification about an action that is
 * GOING to be performed by the {@see $subject}, and which an event
 * listener can cancel before it is performed.
 *
 * Intentions are conventionally named in the present continuous tense,
 * for example `PathChanging`, and paired with an {@see Event} named in
 * the past tense, for example `PathChanged`, which is dispatched after
 * the action is performed.
 *
 * ```
 * final class PathChanging extends Intention {}
 *
 * $listener->addEventListener(PathChanging::class, function (PathChanging $e): void {
 *     $e->cancel(); // The path will not be changed
 * });
 * ```
 *
 * Note: Cancelling the intention does NOT stop its propagation, so the
 *       rest of the event listeners are still called and can see the
 *       {@see $isCancelled} status. To stop the propagation use the
 *       {@see stopPropagation()} method.
 *
 * @template-covariant TSubject of object
 *
 * @template-extends Event<TSubject>
 */
abstract class Intention extends Event
{
    /**
     * Gets the cancellation status of the intention.
     */
    public private(set) bool $isCancelled = false;

    /**
     * Cancels the intention, so the action will NOT be performed.
     */
    public function cancel(): void
    {
        $this->isCancelled = true;
    }
}
