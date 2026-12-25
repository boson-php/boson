<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container, string $context): void {
    $container->services()
        ->load('Boson\Component\Container\Tests\Stub\\', '../Stub/')
        ->exclude('../Stub/{ServiceDecorator,ServiceExtension,Testing*}.php');
};
