<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;

/**
 * Generates the code of the compiled layer and all layers nested in it.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerDumper
{
    private const string CLASS_PREFIX = 'Layer';

    public function __construct(
        /**
         * The beginning of the class names, followed by the number of the layer.
         *
         * @var non-empty-string
         */
        private string $classPrefix = self::CLASS_PREFIX,
    ) {}

    /**
     * @param non-empty-string $namespace the namespace of the generated classes,
     *        must be unique among all builds used by the same process
     * @param non-empty-string|null $pathname the file in which the code will be stored,
     *        its directory must exist, required to make the code relocatable
     */
    public function dump(Layer $layer, string $namespace, ?string $pathname = null): CompiledContainers
    {
        $code = '';
        $classes = [];

        foreach ($layer->tree as $index => $current) {
            // The name of the context may be not suitable for the name of the class
            $class = $this->classPrefix . $index;

            $classes[$current->name] = $namespace . '\\' . $class;
            $code .= $this->dumpContainer(
                container: $current->container,
                namespace: $namespace,
                class: $class,
                pathname: $pathname,
            );
        }

        // The classes do not exist until the code is executed
        // @phpstan-ignore argument.type
        return new CompiledContainers($code, $classes);
    }

    private function dumpContainer(
        ContainerBuilder $container,
        string $namespace,
        string $class,
        ?string $pathname,
    ): string {
        $code = new PhpDumper($container)->dump([
            'class' => $class,
            'namespace' => $namespace,
            'file' => $pathname,
        ]);

        // An array is returned only with the "as_files" option
        // @phpstan-ignore argument.type
        return \substr($code, \strlen('<?php'));
    }
}
