<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener\Tests;

use Boson\Contracts\EventListener\Event;
use Boson\Contracts\EventListener\Intention;
use Psr\EventDispatcher\StoppableEventInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class EventTest
{
    public function testEventKeepsSubject(): void
    {
        $subject = new \stdClass();

        $event = new class ($subject) extends Event {};

        Assert::same($event->subject, $subject);
    }

    public function testEventTimeDefaultsToHighResolutionTime(): void
    {
        $before = \hrtime(true);

        $event = new class (new \stdClass()) extends Event {};

        Assert::true($event->time >= $before);
        Assert::true($event->time <= \hrtime(true));
    }

    public function testEventTimeCanBePassed(): void
    {
        $event = new class (new \stdClass(), 42) extends Event {};

        Assert::same($event->time, 42);
    }

    public function testEventPropagationCanBeStopped(): void
    {
        $event = new class (new \stdClass()) extends Event {};

        Assert::false($event->isPropagationStopped());

        $event->stopPropagation();

        Assert::true($event->isPropagationStopped());
        Assert::true($event->isPropagationStopped);
    }

    public function testEventIsStoppablePsrEvent(): void
    {
        Assert::true(\is_subclass_of(Event::class, StoppableEventInterface::class));
    }

    public function testIntentionCanBeCancelled(): void
    {
        $intention = new class (new \stdClass()) extends Intention {};

        Assert::false($intention->isCancelled);

        $intention->cancel();

        Assert::true($intention->isCancelled);
    }

    public function testIntentionIsEvent(): void
    {
        Assert::true(\is_subclass_of(Intention::class, Event::class));
    }
}
