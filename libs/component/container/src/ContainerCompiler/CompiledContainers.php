<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Symfony\Component\DependencyInjection\Container;

/**
 * The generated code of containers of all contexts.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class CompiledContainers
{
    public function __construct(
        /**
         * The PHP code that declares all classes, without the opening tag.
         */
        public string $code,
        /**
         * The names of the declared classes, indexed by the context name.
         *
         * @var non-empty-array<non-empty-string, class-string<Container>>
         */
        public array $classes,
    ) {}
}
