<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class DependencyOnDescendantException extends ContainerException
{
    /**
     * @param string $service the identifier of the dependent service
     * @param string $context the context of the dependent service
     * @param string $dependency the identifier of the required service
     * @param string $descendant the context of the required service
     */
    public static function becauseServiceIsDefinedInDescendant(
        string $service,
        string $context,
        string $dependency,
        string $descendant,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" of the "%s" context cannot depend on the service "%s", '
            . 'because it is defined in the nested "%s" context';

        return new self(\sprintf($message, $service, $context, $dependency, $descendant), previous: $previous);
    }
}
