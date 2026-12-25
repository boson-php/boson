<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

final readonly class Subscriber implements ServiceSubscriberInterface
{
    public function __construct(
        public ContainerInterface $locator,
    ) {}

    public static function getSubscribedServices(): array
    {
        return [ServiceInterface::class, Service::class];
    }
}
