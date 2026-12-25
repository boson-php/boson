<?php

declare(strict_types=1);

namespace Boson\Component\Container;

use Boson\Component\Container\ContainerCompiler\CompiledContainers;
use Boson\Component\Container\ContainerCompiler\LayerCompiler;
use Boson\Component\Container\ContainerCompiler\LayerDumper;
use Boson\Component\Container\ContainerCompiler\LayerLoader;
use Boson\Component\Container\Exception\ContainerException;

/**
 * Converts configuration files into the code of containers.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ContainerCompiler
{
    public function __construct(
        private LayerLoader $loader = new LayerLoader(),
        private LayerCompiler $compiler = new LayerCompiler(),
        private LayerDumper $dumper = new LayerDumper(),
    ) {}

    /**
     * @param non-empty-list<non-empty-string> $files
     * @param non-empty-string $namespace the namespace of the generated classes,
     *        must be unique among all builds used by the same process
     * @param non-empty-string|null $pathname the file in which the code will be stored,
     *        its directory must exist, required to make the code relocatable
     *
     * @throws ContainerException in case of the contexts contradict each other
     */
    public function compile(
        Context $context,
        array $files,
        string $namespace,
        ?string $pathname = null,
    ): CompiledContainers {
        $layer = $this->loader->load($context, $files);

        $this->compiler->compile($layer);

        return $this->dumper->dump($layer, $namespace, $pathname);
    }
}
