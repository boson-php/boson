<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class InvalidLayerException extends ContainerException
{
    public static function becauseNameIsNotUnique(string $name, ?\Throwable $previous = null): self
    {
        $message = \sprintf('The layer name "%s" is already in use', $name);

        return new self($message, previous: $previous);
    }

    public static function becauseSectionIsNested(
        string $section,
        string $file,
        string $layer,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The "%s" section in "%s" cannot be used here, because this part of the configuration '
            . 'has been loaded for the "%s" layer only';

        return new self(\sprintf($message, $section, $file, $layer), previous: $previous);
    }

    public static function becauseSectionIsNotArray(
        string $section,
        string $file,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The "%s" section in "%s" must contain an array';

        return new self(\sprintf($message, $section, $file), previous: $previous);
    }
}
