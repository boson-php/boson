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
        foreach ($this->layer->children as $child) {
            $this->compiler->compile($child);
        }

        $exports = new ExportServicesPass($this->layer);

        // Exporting after each child would make the visibility of
        // services depend on the order in which children are declared
        foreach ($this->layer->descendants as $descendant) {
            $exports->process($descendant->container);
        }
    }
}
