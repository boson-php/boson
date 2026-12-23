<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Exception;

/**
 * Occurs in case of the body of a message cannot be read as a string.
 */
final class UnsupportedBodyException extends BodyDecoderException
{
    public static function becauseBodyTypeIsNotSupported(string $type, ?\Throwable $prev = null): self
    {
        $message = \sprintf('The body must be a string or a sequence of strings, but %s given', $type);

        return new self($message, previous: $prev);
    }

    public static function becauseBodyIsAlreadyRead(?\Throwable $prev = null): self
    {
        return new self('The body can be read only once, and it has already been read', previous: $prev);
    }

    public static function becauseChunkTypeIsNotSupported(string $type, ?\Throwable $prev = null): self
    {
        $message = \sprintf('A chunk of the body must be a string, but %s given', $type);

        return new self($message, previous: $prev);
    }
}
