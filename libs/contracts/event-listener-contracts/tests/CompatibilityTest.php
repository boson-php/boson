<?php

declare(strict_types=1);

namespace Boson\Contracts\EventListener\Tests;

use Boson\Contracts\EventListener\EventListenerInterface;
use Boson\Contracts\EventListener\SubscriptionInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Testo\Assert;
use Testo\Assert\ExpectNoAssertions;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    #[ExpectNoAssertions]
    public function testEventListenerCompatibility(): void
    {
        new class implements EventListenerInterface {
            public function addEventListener(string $event, callable $listener): SubscriptionInterface {}

            public function getListenersForEvent(object|string $event): iterable {}
        };
    }

    public function testEventListenerIsPsrListenerProvider(): void
    {
        Assert::true(\is_subclass_of(EventListenerInterface::class, ListenerProviderInterface::class));
    }

    #[ExpectNoAssertions]
    public function testSubscriptionCompatibility(): void
    {
        new class implements SubscriptionInterface {
            public string $event {
                get => '';
            }

            public bool $isCancelled {
                get => false;
            }

            public function cancel(): void {}
        };
    }
}
