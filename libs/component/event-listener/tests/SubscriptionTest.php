<?php

declare(strict_types=1);

namespace Boson\Component\EventListener\Tests;

use Boson\Component\EventListener\Subscription;
use Boson\Component\EventListener\Tests\Stub\ExampleEvent;
use Testo\Assert;
use Testo\Test;

#[Test]
final class SubscriptionTest
{
    public function testSubscriptionIsNotCancelledByDefault(): void
    {
        $calls = 0;

        $subscription = new Subscription(ExampleEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        Assert::same($subscription->event, ExampleEvent::class);
        Assert::false($subscription->isCancelled);
        Assert::same($calls, 0);
    }

    public function testSubscriptionIsCancelledOnlyOnce(): void
    {
        $calls = 0;

        $subscription = new Subscription(ExampleEvent::class, static function () use (&$calls): void {
            ++$calls;
        });

        $subscription->cancel();
        $subscription->cancel();

        Assert::true($subscription->isCancelled);
        Assert::same($calls, 1);
    }

    /**
     * The subscription is already cancelled when the function is
     * called, so the cancellation from inside of it does nothing.
     */
    public function testSubscriptionIsCancelledBeforeFunctionIsCalled(): void
    {
        $calls = 0;
        $subscription = null;

        $subscription = new Subscription(ExampleEvent::class, static function () use (&$calls, &$subscription): void {
            ++$calls;

            $subscription?->cancel();
        });

        $subscription->cancel();

        Assert::same($calls, 1);
    }

    public function testCancellationFunctionIsReleased(): void
    {
        $captured = new \stdClass();
        $reference = \WeakReference::create($captured);

        $subscription = new Subscription(ExampleEvent::class, static function () use ($captured): void {
            $captured->isCalled = true;
        });

        unset($captured);

        Assert::notNull($reference->get());

        $subscription->cancel();

        Assert::null($reference->get());
    }
}
