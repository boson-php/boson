<?php

declare(strict_types=1);

namespace Boson\Exception;

final class ApplicationCreationException extends ApplicationException
{
    public static function becauseNativeErrorOccurred(int $code, ?\Throwable $previous = null): self
    {
        $message = \sprintf('Could not create an application, native error code is %d', $code);

        return new self($message, $code, $previous);
    }
}
