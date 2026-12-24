<?php

declare(strict_types=1);

namespace Boson\Window\Exception;

final class WindowCreationException extends WindowException
{
    public static function becauseNativeErrorOccurred(int $code, ?\Throwable $previous = null): self
    {
        $message = \sprintf('Could not create a window, native error code is %d', $code);

        return new self($message, $code, $previous);
    }
}
