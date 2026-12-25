<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class ContainerDisposedException extends ContainerException
{
    public static function becauseContainerIsDisposed(string $layer, ?\Throwable $previous = null): self
    {
        $message = \sprintf('The container of the "%s" layer has been disposed and cannot be used', $layer);

        return new self($message, previous: $previous);
    }
}
