<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Symfony\Component\DependencyInjection\Compiler\AbstractRecursivePass;

/**
 * Makes services of the owner available to the compiled descendant that uses them.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ExportServicesPass extends AbstractRecursivePass
{
    protected bool $skipScalars = true;

    public function __construct(
        private readonly Layer $owner,
    ) {}

    protected function processValue(mixed $value, bool $isRoot = false): mixed
    {
        if (!$value instanceof ImportedDefinition) {
            return parent::processValue($value, $isRoot);
        }

        if ($value->owner === $this->owner->name) {
            $this->owner->container->getDefinition($value->service)
                ->setPublic(true);
        }

        return $value;
    }
}
