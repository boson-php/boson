<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

final class ServiceExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $container->register(Service::class, Service::class);
    }

    public function getAlias(): string
    {
        return 'stub';
    }
}
