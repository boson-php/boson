<?php

declare(strict_types=1);

namespace Boson\Component\EventListener;

use Boson\Contracts\EventListener\EventListenerInterface;
use Boson\Contracts\EventListener\SubscriptionInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * A registry of the event listeners that dispatches an event to its own
 * listeners first and then passes it to the parent dispatcher, if any.
 *
 * ```
 * $application = new EventListener();
 * $window = new EventListener($application);
 *
 * $application->addEventListener(Clicked::class, function (Clicked $e): void {
 *     echo 'application';
 * });
 *
 * $window->addEventListener(Clicked::class, function (Clicked $e): void {
 *     echo 'window';
 * });
 *
 * $window->dispatch(new Clicked()); // "window", then "application"
 * ```
 *
 * A listener receives the events of exactly the class it is subscribed
 * to, in the order of the subscription. An event with the stopped
 * propagation is passed neither to the rest of the listeners nor to
 * the parent dispatcher.
 */
final class EventListener implements EventListenerInterface, EventDispatcherInterface
{
    /**
     * The listeners by the event class and the identifier of the subscription.
     *
     * @var array<class-string, array<int, callable(never): mixed>>
     */
    private array $listeners = [];

    /**
     * The identifier of the last subscription, which is never reused.
     */
    private int $lastSubscriptionId = 0;

    public function __construct(
        /**
         * The dispatcher that receives an event after the own listeners.
         */
        private readonly ?EventDispatcherInterface $parent = null,
    ) {}

    public function addEventListener(string $event, callable $listener): SubscriptionInterface
    {
        $id = ++$this->lastSubscriptionId;

        $this->listeners[$event][$id] = $listener;

        // The subscription must not keep the registry alive
        $registry = \WeakReference::create($this);

        return new Subscription($event, static function () use ($registry, $event, $id): void {
            $registry->get()?->removeEventListener($event, $id);
        });
    }

    /**
     * @param class-string $event
     */
    private function removeEventListener(string $event, int $id): void
    {
        unset($this->listeners[$event][$id]);

        if (($this->listeners[$event] ?? []) === []) {
            unset($this->listeners[$event]);
        }
    }

    /**
     * Returns the own listeners of the event, without the ones
     * of the parent dispatcher.
     */
    public function getListenersForEvent(object|string $event): iterable
    {
        if (\is_object($event)) {
            $event = $event::class;
        }

        foreach ($this->listeners[$event] ?? [] as $id => $listener) {
            // A subscription may be cancelled while the listeners are iterated
            if (isset($this->listeners[$event][$id])) {
                // @phpstan-ignore generator.valueType (the listener is stored by the class of the event it accepts)
                yield $listener;
            }
        }
    }

    /**
     * @template TArgEvent of object
     *
     * @param TArgEvent $event
     *
     * @return TArgEvent
     */
    public function dispatch(object $event): object
    {
        foreach ($this->getListenersForEvent($event) as $listener) {
            if (self::isPropagationStopped($event)) {
                return $event;
            }

            $listener($event);
        }

        if ($this->parent !== null && !self::isPropagationStopped($event)) {
            $this->parent->dispatch($event);
        }

        return $event;
    }

    private static function isPropagationStopped(object $event): bool
    {
        return $event instanceof StoppableEventInterface
            && $event->isPropagationStopped();
    }
}
