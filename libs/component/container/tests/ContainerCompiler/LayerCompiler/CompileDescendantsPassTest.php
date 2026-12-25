<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\CompileDescendantsPass;
use Boson\Component\Container\Context;
use Boson\Component\Container\Tests\Stub\Holder;
use Boson\Component\Container\Tests\Stub\Service;
use Symfony\Component\DependencyInjection\Reference;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

#[Test]
#[Covers(CompileDescendantsPass::class)]
final class CompileDescendantsPassTest
{
    public function testVisibilityDoesNotDependOnTheOrderOfSiblings(): void
    {
        $app = new Layer(new Context('app', contexts: [
            new Context('one', contexts: [new Context('nested')]),
            new Context('two'),
        ]));

        [$one, $nested, $two] = $app->descendants;

        $app->container->register('service', Service::class);

        foreach ([$one, $nested] as $layer) {
            $layer->container->register('holder.' . $layer->name, Holder::class)
                ->setArguments([new Reference('service')])
                ->setPublic(true);
        }

        new LayerCompiler()->compile($app);

        Assert::true($app->container->getDefinition('service')->isPublic());
        Assert::false($two->container->has('service'));
    }
}
