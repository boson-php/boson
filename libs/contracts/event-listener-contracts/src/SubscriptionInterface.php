<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener;

/**
 * Representation of a subscription of a listener to an event, returned
 * by the {@see EventListenerInterface::addEventListener()} method.
 *
 * @template-covariant TEvent of object = object
 */
interface SubscriptionInterface
{
    /**
     * Gets an event (class) name the listener is subscribed to.
     *
     * @var class-string<TEvent>
     */
    public string $event { get; }

    /**
     * Returns {@see true} in case of the subscription is
     * cancelled, {@see false} otherwise.
     */
    public bool $isCancelled { get; }

    /**
     * Cancels the subscription.
     *
     * After cancellation the listener is no longer provided by the
     * {@see EventListenerInterface::getListenersForEvent()} method and
     * the {@see $isCancelled} property contains {@see true}.
     *
     * Cancelling an already cancelled subscription does nothing.
     */
    public function cancel(): void;
}
