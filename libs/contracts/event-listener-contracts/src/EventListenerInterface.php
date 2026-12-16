<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener;

use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * A listener is added using the {@see addEventListener()} method and
 * removed using the {@see SubscriptionInterface::cancel()} method of the
 * returned subscription.
 */
interface EventListenerInterface extends ListenerProviderInterface
{
    /**
     * @template TArgEvent of object
     *
     * @param class-string<TArgEvent> $event
     * @param callable(TArgEvent):mixed $listener the listener callback,
     *        the returned value of which is ignored
     *
     * @return SubscriptionInterface<TArgEvent>
     */
    public function addEventListener(string $event, callable $listener): SubscriptionInterface;

    /**
     * @template TArgEvent of object
     *
     * @param class-string<TArgEvent>|TArgEvent $event
     *
     * @return iterable<array-key, callable(TArgEvent):mixed> An iterable (array,
     *         iterator, or generator) of callables. Each callable MUST be
     *         type-compatible with $event.
     */
    public function getListenersForEvent(object|string $event): iterable;
}
