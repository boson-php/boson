<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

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
        private ExportPublisher $exports = new ExportPublisher(),
    ) {}

    public function process(ContainerBuilder $container): void
    {
        foreach ($this->layer->children as $child) {
            $this->compiler->compile($child);
        }

        // Publishing after each child would make the visibility of
        // services depend on the order in which children are declared
        $this->exports->publish($this->layer);
    }
}
