<?php

declare(strict_types=1);

namespace Boson\Tests\Unit\Dispatcher;

use Boson\Dispatcher\DelegateEventListener;
use Boson\Dispatcher\EventListener;
use Boson\Tests\Unit\Dispatcher\Stub\TestingEventListenerContainerStub;
use Testo\Assert;
use Testo\Test;

#[Test]
final class GCEventListenerTest
{
    public function testMemoryFreedAfterDisposeDispatcher(): void
    {
        [$container, $reference] = $this->getEventListenerContainerStub(new EventListener());

        // Reference must not be empty when container is defined
        Assert::notNull($reference->get());

        // Trigger listener
        $container->dispatch($this);

        // Remove container
        unset($container);

        // Listener must be removed
        Assert::null($reference->get());
    }

    public function testDelegateMemoryFreedAfterDisposeDispatcher(): void
    {
        // Parent event listener
        $parent = new EventListener();

        [$container, $reference] = $this->getEventListenerContainerStub(
            listener: new DelegateEventListener($parent),
        );

        // Reference must not be empty when container is defined
        Assert::notNull($reference->get());

        // Trigger listener
        $container->dispatch($this);

        // Remove container
        unset($container);

        // Listener must be removed
        Assert::null($reference->get());

        // Keep reference to parent event listener
        Assert::notNull($parent);
    }

    /**
     * Using an external function/method is required to remove
     * all internal references to the listener and start the GC process.
     */
    private function getEventListenerContainerStub(EventListener $listener): array
    {
        $callback = function (object $e): void {
            // Keep reference to "this" to check that the additional
            // internal reference does not affect the GC cleanup process.
            if ($e === $this) {
                // do nothing
            }
        };

        $reference = \WeakReference::create($callback);

        $container = new TestingEventListenerContainerStub($listener);
        $container->addEventListener(self::class, $callback);

        return [$container, $reference];
    }
}
