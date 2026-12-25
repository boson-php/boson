<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDumper;
use Boson\Component\Container\Context;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(LayerDumper::class)]
final class LayerDumperTest
{
    public function testClassesOfLayers(): void
    {
        $layer = new Layer(new Context('app', contexts: [new Context('my-window')]));
        new LayerCompiler()->compile($layer);

        $containers = new LayerDumper('Test')->dump($layer, 'Generated');

        eval($containers->code);

        Assert::same($containers->classes, ['app' => 'Generated\Test0', 'my-window' => 'Generated\Test1']);
        Assert::true(new $containers->classes['my-window']()->isCompiled());
    }

    public function testCodeIsRelocatable(): void
    {
        $config = new TestingConfig(['source/var/.keep' => '', 'target/var/.keep' => '']);

        // Symfony compares the paths with the real one
        $directory = \realpath($config->directory) . \DIRECTORY_SEPARATOR;
        $pathname = $directory . 'target/var/container.php';

        $layer = new Layer(new Context('app'));
        $layer->container->setParameter('path', $directory . 'source/public');
        new LayerCompiler()->compile($layer);

        $containers = new LayerDumper()
            ->dump($layer, 'Relocated', $directory . 'source/var/container.php');

        \file_put_contents($pathname, '<?php' . $containers->code);

        require $pathname;

        Assert::same(new $containers->classes['app']()->getParameter('path'), $directory . 'target/public');
    }
}
