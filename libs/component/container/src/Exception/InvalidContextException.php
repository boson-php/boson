<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class InvalidContextException extends ContainerException
{
    public static function becauseNameIsNotUnique(string $name, ?\Throwable $previous = null): self
    {
        $message = \sprintf('The context "%s" is declared more than once', $name);

        return new self($message, previous: $previous);
    }

    public static function becauseSectionBelongsToRoot(
        string $section,
        string $file,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The "%s" section in "%s" is not allowed, define services of the root context at the top level';

        return new self(\sprintf($message, $section, $file), previous: $previous);
    }

    public static function becauseSectionIsNested(
        string $section,
        string $file,
        string $context,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The "%s" section in "%s" cannot be used here, because this part of the configuration '
            . 'has been loaded for the "%s" context only';

        return new self(\sprintf($message, $section, $file, $context), previous: $previous);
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
