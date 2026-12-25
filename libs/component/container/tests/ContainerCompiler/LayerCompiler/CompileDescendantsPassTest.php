<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\CompileDescendantsPass;
use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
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
        $root = new Layer(new LayerDeclaration('root', children: [
            new LayerDeclaration('one', children: [new LayerDeclaration('nested')]),
            new LayerDeclaration('two'),
        ]));

        [$one, $nested, $two] = $root->descendants;

        $root->container->register('service', Service::class);

        foreach ([$one, $nested] as $layer) {
            $layer->container->register('holder.' . $layer->name, Holder::class)
                ->setArguments([new Reference('service')])
                ->setPublic(true);
        }

        new LayerCompiler()->compile($root);

        Assert::true($root->container->getDefinition('service')->isPublic());
        Assert::false($two->container->has('service'));
    }
}
