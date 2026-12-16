---
name: boson-event-listener
description: Subscribes to and dispatches events with boson-php/event-listener, a PSR-14 dispatcher whose events bubble to a parent dispatcher. Use when adding or cancelling event listeners, dispatching events, declaring Event or Intention classes, chaining dispatchers, or when EventListener, addEventListener, SubscriptionInterface, stopPropagation or cancel appear.
---

# boson-event-listener

`boson-php/event-listener` provides `EventListener`: a registry of listeners that is also
a PSR-14 dispatcher. An event goes to the own listeners first and then to the parent
dispatcher, so the events bubble.

## Install

```bash
composer require boson-php/event-listener
```

Requires PHP 8.5. The base `Event` and `Intention` classes come with
`boson-php/event-listener-contracts`, which is installed as a dependency.

## Listen and dispatch

```php
use Boson\Component\EventListener\EventListener;

$listener = new EventListener();

$subscription = $listener->addEventListener(Clicked::class, function (Clicked $e): void {
    echo 'clicked';
});

$listener->dispatch(new Clicked($button)); // "clicked"

$subscription->cancel();

$listener->dispatch(new Clicked($button)); // Nothing happens
```

There is no `removeEventListener()`: keep the returned subscription and call `cancel()`.
`$subscription->isCancelled` and `$subscription->event` are properties.

## Chain dispatchers

The constructor accepts a parent, which is any PSR-14 dispatcher:

```php
$application = new EventListener($container->get(EventDispatcherInterface::class));
$window = new EventListener($application);

$window->dispatch(new Clicked($button)); // window listeners, application ones, then the container one
$application->dispatch(new Clicked($button)); // the window listeners are NOT called
```

## Declare events

An event is any object. Extend `Event` to get the subject, the time and the propagation
control, extend `Intention` for an action that a listener may cancel:

```php
use Boson\Contracts\EventListener\Event;
use Boson\Contracts\EventListener\Intention;

/** @template-extends Intention<Document> */
final class PathChanging extends Intention {}

/** @template-extends Event<Document> */
final class PathChanged extends Event {}
```

Name an intention in the present continuous tense (`PathChanging`) and the event that
follows it in the past tense (`PathChanged`). The sender checks the intention itself:

```php
$intention = $listener->dispatch(new PathChanging($document));

if ($intention->isCancelled) {
    return;
}

$document->path = $path;

$listener->dispatch(new PathChanged($document));
```

A listener cancels the action or stops the bubbling:

```php
$listener->addEventListener(PathChanging::class, function (PathChanging $e): void {
    $e->cancel();          // the action will not be performed
    $e->stopPropagation(); // the rest of the listeners and the parent are not called
});
```

## Gotchas

- A listener receives events of exactly the class it is subscribed to. Subscribing to a
  parent class or an interface does not catch the child events.
- `cancel()` on an intention does not stop the propagation: the other listeners are
  still called and see `$e->isCancelled`. Call `stopPropagation()` for that.
- Stopping works for any `Psr\EventDispatcher\StoppableEventInterface`. A plain object
  cannot be stopped and always reaches the parent.
- The listeners are called in the order of the subscription, there are no priorities.
- `getListenersForEvent()` returns the own listeners only, without the ones of the parent.
- `$e->subject` is the object that sent the event. `$e->time` is a monotonic
  `\hrtime()` value in nanoseconds, not a Unix timestamp.
- `dispatch()` returns the same event object, the values returned by the listeners are
  ignored.
- The registry holds the listener strongly. A closure that captures `$this` keeps the
  object alive until the subscription is cancelled or the registry is destroyed.
