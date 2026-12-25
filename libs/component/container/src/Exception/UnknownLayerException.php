<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class UnknownLayerException extends ContainerException
{
    /**
     * @param list<string> $layers the names of all known layers
     */
    public static function becauseLayerIsNotDefined(
        string $name,
        string $file,
        array $layers,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The layer "%s" used in "%s" is not defined, known layers are [%s]';

        return new self(\sprintf($message, $name, $file, \implode(', ', $layers)), previous: $previous);
    }

    /**
     * @param list<string> $layers the names of all known layers
     */
    public static function becauseParentIsNotDefined(
        string $name,
        string $parent,
        array $layers,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The parent "%s" of the layer "%s" must be added before it, known layers are [%s]';

        return new self(\sprintf($message, $parent, $name, \implode(', ', $layers)), previous: $previous);
    }

    /**
     * @param list<string> $layers the names of all nested layers
     */
    public static function becauseLayerIsNotNested(
        string $name,
        array $layers,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The container of the layer "%s" cannot be created, available layers are [%s]';

        return new self(\sprintf($message, $name, \implode(', ', $layers)), previous: $previous);
    }
}
