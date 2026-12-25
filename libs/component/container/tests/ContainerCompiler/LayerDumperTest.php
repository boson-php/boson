<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\ContainerCompiler\LayerDumper;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(LayerDumper::class)]
final class LayerDumperTest
{
    public function testNameOfLayerIsNotSuitableForClass(): void
    {
        $layer = new Layer(new LayerDeclaration('root', children: [new LayerDeclaration('my-window')]));
        new LayerCompiler()->compile($layer);

        $factory = eval(new LayerDumper('Test')->dump($layer, 'Generated'));

        Assert::same($factory->create('my-window')->name, 'my-window');
        Assert::true(\class_exists('Generated\Test1', false));
    }

    public function testCodeIsRelocatable(): void
    {
        $config = new TestingConfig(['source/var/.keep' => '', 'target/var/.keep' => '']);

        // Symfony compares the paths with the real one
        $directory = \realpath($config->directory) . \DIRECTORY_SEPARATOR;
        $pathname = $directory . 'target/var/container.php';

        $layer = new Layer(new LayerDeclaration('root'));
        $layer->container->setParameter('path', $directory . 'source/public');
        $layer->container->register('holder', Holder::class)
            ->setArguments(['%path%'])
            ->setPublic(true);
        new LayerCompiler()->compile($layer);

        $code = new LayerDumper()->dump($layer, 'Relocated', $directory . 'source/var/container.php');

        \file_put_contents($pathname, '<?php' . $code);

        $factory = require $pathname;

        Assert::same($factory->root->get('holder')->value, $directory . 'target/public');
    }
}
