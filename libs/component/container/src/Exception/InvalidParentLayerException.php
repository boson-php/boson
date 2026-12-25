<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class InvalidParentLayerException extends ContainerException
{
    public static function becauseLayerIsNotParent(
        string $layer,
        ?string $expected,
        string $actual,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The parent of the "%s" layer must be a container of the "%s" layer, but "%s" was passed';

        return new self(\sprintf($message, $layer, $expected, $actual), previous: $previous);
    }

    public static function becauseContainerIsForeign(
        string $layer,
        string $parent,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The container of the "%s" layer passed as the parent of the "%s" layer '
            . 'was not created by the same factory';

        return new self(\sprintf($message, $parent, $layer), previous: $previous);
    }
}
