<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class ImportedServiceModifiedException extends ContainerException
{
    public static function becauseServiceBelongsToAncestor(
        string $id,
        string $layer,
        string $ancestor,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" belongs to the "%s" layer and cannot be modified by the "%s" layer, '
            . 'check the compiler passes registered in the last one';

        return new self(\sprintf($message, $id, $ancestor, $layer), previous: $previous);
    }

    public static function becauseServiceIsInherited(
        string $id,
        string $layer,
        string $ancestor,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" of the "%s" layer cannot use a service of the "%s" layer as its parent '
            . 'or as a part of its decoration stack, define all its options explicitly instead';

        return new self(\sprintf($message, $id, $layer, $ancestor), previous: $previous);
    }
}
