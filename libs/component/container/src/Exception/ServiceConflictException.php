<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class ServiceConflictException extends ContainerException
{
    public static function becauseServiceIsAlreadyDefined(
        string $id,
        string $context,
        string $ancestor,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The service "%s" of the "%s" context is already defined in the "%s" context. '
            . 'Exclude it from one of them (for example, using the "exclude" option of the resource) '
            . 'or use "decorates" to replace it';

        return new self(\sprintf($message, $id, $context, $ancestor), previous: $previous);
    }
}
