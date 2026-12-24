<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Exception\Environment;

final class UnsupportedArchitectureException extends EnvironmentException
{
    public static function becauseArchitectureIsInvalid(string $architecture, ?\Throwable $previous = null): self
    {
        $message = \sprintf('Unsupported "%s" CPU architecture', $architecture);

        return new self($message, 0, $previous);
    }
}
