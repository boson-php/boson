<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class ImportedServiceModifiedException extends ContainerException
{
    public static function becauseServiceBelongsToAncestor(
        string $id,
        string $context,
        string $ancestor,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" belongs to the "%s" context and cannot be modified by the "%s" context, '
            . 'check the compiler passes registered in the last one';

        return new self(\sprintf($message, $id, $ancestor, $context), previous: $previous);
    }

    public static function becauseServiceIsInherited(
        string $id,
        string $context,
        string $ancestor,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" of the "%s" context cannot use a service of the "%s" context as its parent '
            . 'or as a part of its decoration stack, define all its options explicitly instead';

        return new self(\sprintf($message, $id, $context, $ancestor), previous: $previous);
    }
}
