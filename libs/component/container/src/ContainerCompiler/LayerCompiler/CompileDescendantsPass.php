<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Compiles the layers nested in the given one.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class CompileDescendantsPass implements CompilerPassInterface
{
    public function __construct(
        private Layer $layer,
        private LayerCompiler $compiler,
    ) {}

    public function process(ContainerBuilder $container): void
    {
        // The result should not depend on the order of the children
        $this->compileChildren();
        $this->exportServices();
    }

    private function compileChildren(): void
    {
        foreach ($this->layer->children as $child) {
            $this->compiler->compile($child);
        }
    }

    private function exportServices(): void
    {
        $exports = new ExportServicesPass($this->layer);

        foreach ($this->layer->descendants as $descendant) {
            $exports->process($descendant->container);
        }
    }
}
