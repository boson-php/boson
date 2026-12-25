<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests;

use Boson\Component\Container\ContainerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\Tests\Stub\TestingConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(ContainerCompiler::class)]
final class ContainerCompilerTest
{
    public function testPathsAreRelativeToTheGivenFile(): void
    {
        $config = new TestingConfig(['services.yaml' => '']);

        // Symfony compares the paths with the real one
        $directory = \realpath($config->directory) . \DIRECTORY_SEPARATOR;
        $configure = static function (ContainerBuilder $container) use ($directory): void {
            $container->setParameter('path', $directory . 'public');
        };

        $code = new ContainerCompiler()->compile(
            declaration: new LayerDeclaration('root', configure: $configure),
            files: [$directory . 'services.yaml'],
            namespace: __FUNCTION__,
            pathname: $directory . 'container.php',
        );

        Assert::string($code)->notContains(\basename($config->directory));
    }
}
