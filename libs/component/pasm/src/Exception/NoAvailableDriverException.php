<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Exception;

final class NoAvailableDriverException extends PasmException
{
    public static function becauseNoDriverSupported(?\Throwable $prev = null): self
    {
        $message = \sprintf('No suitable driver found for the "%s" operating system', \PHP_OS_FAMILY);

        return new self($message, previous: $prev);
    }
}
