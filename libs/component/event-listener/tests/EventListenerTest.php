<?php

declare(strict_types=1);

namespace Boson\Component\EventListener\Tests;

use Boson\Component\EventListener\EventListener;
use Boson\Component\EventListener\Tests\Stub\AnotherEvent;
use Boson\Component\EventListener\Tests\Stub\ExampleEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class EventListenerTest
{
    public function testDispatchReturnsSameEvent(): void
    {
        $event = new ExampleEvent();

        Assert::same(new EventListener()->dispatch($event), $event);
    }

    public function testListenersAreCalledInOrderOfSubscription(): void
    {
        $listener = new EventListener();
        $calls = [];

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'first';
        });

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'second';
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, ['first', 'second']);
    }

    public function testListenerReceivesDispatchedEvent(): void
    {
        $listener = new EventListener();
        $event = new ExampleEvent();
        $received = null;

        $listener->addEventListener(ExampleEvent::class, static function (ExampleEvent $e) use (&$received): void {
            $received = $e;
        });

        $listener->dispatch($event);

        Assert::same($received, $event);
    }

    public function testListenerOfAnotherEventIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = 0;

        $listener->addEventListener(AnotherEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 0);
    }

    /**
     * The listener subscribed to a parent class does not
     * receive the events of its children.
     */
    public function testListenerOfParentClassIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = 0;

        $listener->addEventListener(\stdClass::class, static function () use (&$calls): void {
            ++$calls;
        });

        $listener->dispatch(new class extends \stdClass {});

        Assert::same($calls, 0);
    }

    public function testEventIsPassedToParentAfterOwnListeners(): void
    {
        $root = new EventListener();
        $parent = new EventListener($root);
        $child = new EventListener($parent);
        $calls = [];

        $root->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'root';
        });

        $parent->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'parent';
        });

        $child->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'child';
        });

        $child->dispatch(new ExampleEvent());

        Assert::same($calls, ['child', 'parent', 'root']);
    }

    public function testEventIsNotPassedToChild(): void
    {
        $parent = new EventListener();
        $child = new EventListener($parent);
        $calls = 0;

        $child->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        $parent->dispatch(new ExampleEvent());

        Assert::same($calls, 0);
    }

    /**
     * The parent is any dispatcher, not only the {@see EventListener}.
     */
    public function testEventIsPassedToAnyParentDispatcher(): void
    {
        $parent = self::createDispatcher();
        $event = new ExampleEvent();

        new EventListener($parent)->dispatch($event);

        Assert::same($parent->events, [$event]);
    }

    public function testStoppedEventIsNotPassedToRestOfListeners(): void
    {
        $listener = new EventListener();
        $calls = 0;

        $listener->addEventListener(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->stopPropagation();
        });

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 0);
    }

    public function testStoppedEventIsNotPassedToParent(): void
    {
        $parent = self::createDispatcher();
        $listener = new EventListener($parent);

        $listener->addEventListener(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->stopPropagation();
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($parent->events, []);
    }

    public function testAlreadyStoppedEventIsNotDispatched(): void
    {
        $parent = self::createDispatcher();
        $listener = new EventListener($parent);
        $calls = 0;

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        $event = new ExampleEvent();
        $event->stopPropagation();

        $listener->dispatch($event);

        Assert::same($calls, 0);
        Assert::same($parent->events, []);
    }

    /**
     * Any object is an event, the one that cannot be stopped as well.
     */
    public function testEventOfAnyClassIsDispatched(): void
    {
        $parent = self::createDispatcher();
        $listener = new EventListener($parent);
        $event = new \stdClass();
        $received = null;

        $listener->addEventListener(\stdClass::class, static function (\stdClass $e) use (&$received): void {
            $received = $e;
        });

        $listener->dispatch($event);

        Assert::same($received, $event);
        Assert::same($parent->events, [$event]);
    }

    public function testListenerExceptionIsNotCaught(): never
    {
        $listener = new EventListener();

        $listener->addEventListener(ExampleEvent::class, static function (): never {
            throw new \RuntimeException('listener failure');
        });

        Expect::exception(\RuntimeException::class)
            ->withMessage('listener failure');

        $listener->dispatch(new ExampleEvent());
    }

    public function testListenersAreProvidedByEventClassAndObject(): void
    {
        $listener = new EventListener();

        $first = static function (): void {};
        $second = static function (): void {};

        $listener->addEventListener(ExampleEvent::class, $first);
        $listener->addEventListener(ExampleEvent::class, $second);
        $listener->addEventListener(AnotherEvent::class, static function (): void {});

        Assert::same(self::toList($listener->getListenersForEvent(ExampleEvent::class)), [$first, $second]);
        Assert::same(self::toList($listener->getListenersForEvent(new ExampleEvent())), [$first, $second]);
    }

    public function testListenersOfParentAreNotProvided(): void
    {
        $parent = new EventListener();
        $child = new EventListener($parent);

        $parent->addEventListener(ExampleEvent::class, static function (): void {});

        Assert::same(self::toList($child->getListenersForEvent(ExampleEvent::class)), []);
    }

    public function testSameListenerMayBeSubscribedSeveralTimes(): void
    {
        $listener = new EventListener();
        $calls = 0;

        $callback = static function () use (&$calls): void {
            ++$calls;
        };

        $first = $listener->addEventListener(ExampleEvent::class, $callback);
        $listener->addEventListener(ExampleEvent::class, $callback);

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 2);

        $first->cancel();
        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 3);
    }

    public function testSubscriptionProvidesEventClass(): void
    {
        $subscription = new EventListener()
            ->addEventListener(ExampleEvent::class, static function (): void {});

        Assert::same($subscription->event, ExampleEvent::class);
        Assert::false($subscription->isCancelled);
    }

    public function testCancelledListenerIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = [];

        $first = $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'first';
        });

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'second';
        });

        $first->cancel();
        $first->cancel();

        $listener->dispatch(new ExampleEvent());

        Assert::true($first->isCancelled);
        Assert::same($calls, ['second']);
        Assert::count(self::toList($listener->getListenersForEvent(ExampleEvent::class)), 1);
    }

    /**
     * The listener cancelled by another listener of the same
     * event is not called, even though the event is being dispatched.
     */
    public function testListenerCancelledWhileDispatchingIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = [];
        $second = null;

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls, &$second): void {
            $calls[] = 'first';
            $second?->cancel();
        });

        $second = $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'second';
        });

        $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'third';
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, ['first', 'third']);
    }

    /**
     * The listener added while the event is being dispatched
     * receives only the next events.
     */
    public function testListenerAddedWhileDispatchingIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = 0;

        $listener->addEventListener(ExampleEvent::class, static function () use ($listener, &$calls): void {
            $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
                ++$calls;
            });
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 0);

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, 1);
    }

    /**
     * The listener that replaces all the cancelled ones while the
     * event is being dispatched is not confused with them.
     */
    public function testListenerReplacedWhileDispatchingIsNotCalled(): void
    {
        $listener = new EventListener();
        $calls = [];
        $second = null;

        $first = $listener->addEventListener(ExampleEvent::class, static function () use ($listener, &$calls, &$first, &$second): void {
            $calls[] = 'first';

            $first?->cancel();
            $second?->cancel();

            $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
                $calls[] = 'replacement';
            });
        });

        $second = $listener->addEventListener(ExampleEvent::class, static function () use (&$calls): void {
            $calls[] = 'second';
        });

        $listener->dispatch(new ExampleEvent());

        Assert::same($calls, ['first']);
    }

    /**
     * The subscription does not keep the registry alive, so it is
     * released together with its last reference.
     */
    public function testSubscriptionDoesNotKeepRegistryAlive(): void
    {
        $listener = new EventListener();
        $reference = \WeakReference::create($listener);

        $subscription = $listener->addEventListener(ExampleEvent::class, static function (): void {});

        unset($listener);

        Assert::null($reference->get());

        $subscription->cancel();

        Assert::true($subscription->isCancelled);
    }

    /**
     * The cancelled listener is released, so the objects
     * it references are not kept alive by the registry.
     */
    public function testCancelledListenerIsReleased(): void
    {
        $listener = new EventListener();
        $captured = new \stdClass();
        $reference = \WeakReference::create($captured);

        $subscription = $listener->addEventListener(ExampleEvent::class, static function () use ($captured): void {
            $captured->isCalled = true;
        });

        unset($captured);

        Assert::notNull($reference->get());

        $subscription->cancel();

        Assert::null($reference->get());
    }

    /**
     * @return EventDispatcherInterface&object{events: list<object>}
     */
    private static function createDispatcher(): EventDispatcherInterface
    {
        return new class implements EventDispatcherInterface {
            /**
             * @var list<object>
             */
            public array $events = [];

            public function dispatch(object $event): object
            {
                $this->events[] = $event;

                return $event;
            }
        };
    }

    /**
     * @param iterable<array-key, callable> $listeners
     *
     * @return list<callable>
     */
    private static function toList(iterable $listeners): array
    {
        $result = [];

        foreach ($listeners as $listener) {
            $result[] = $listener;
        }

        return $result;
    }
}
