<?php

declare(strict_types=1);

namespace Boson\Component\EventListener;

use Boson\Contracts\EventListener\SubscriptionInterface;

/**
 * A subscription that is cancelled by the given function.
 *
 * ```
 * $subscription = new Subscription(Clicked::class, function (): void {
 *     echo 'cancelled';
 * });
 *
 * $subscription->cancel(); // "cancelled"
 * $subscription->cancel(); // Nothing happens
 * ```
 *
 * @template-covariant TEvent of object = object
 *
 * @template-implements SubscriptionInterface<TEvent>
 */
final class Subscription implements SubscriptionInterface
{
    public bool $isCancelled {
        get => $this->canceller === null;
    }

    public function __construct(
        /**
         * @var class-string<TEvent>
         */
        public readonly string $event,
        /**
         * The function that removes the listener, or {@see null}
         * in case of the subscription is cancelled.
         *
         * @var (\Closure(): void)|null
         */
        private ?\Closure $canceller,
    ) {}

    public function cancel(): void
    {
        $canceller = $this->canceller;

        if ($canceller === null) {
            return;
        }

        $this->canceller = null;

        $canceller();
    }
}
