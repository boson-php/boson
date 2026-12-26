<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Exception;

final class FunctionReleasedException extends PasmException
{
    public static function becauseMemoryIsReleased(?\Throwable $prev = null): self
    {
        return new self('The memory of the compiled function has already been released', previous: $prev);
    }
}
