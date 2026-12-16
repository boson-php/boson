<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener;

/**
 * @template-covariant TEvent of object = object
 */
interface SubscriptionInterface
{
    /**
     * @var class-string<TEvent>
     */
    public string $event { get; }

    public bool $isCancelled { get; }

    /**
     * After cancellation the listener is no longer provided by the
     * {@see EventListenerInterface::getListenersForEvent()} method and
     * the {@see $isCancelled} property contains {@see true}.
     *
     * Cancelling an already cancelled subscription does nothing.
     */
    public function cancel(): void;
}
