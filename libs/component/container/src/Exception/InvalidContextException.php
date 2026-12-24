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
}
