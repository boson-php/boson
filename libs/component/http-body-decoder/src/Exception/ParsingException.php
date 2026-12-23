<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Exception;

final class ParsingException extends BodyDecoderException
{
    public const int ERROR_CODE_INVALID_BODY = 0x01;

    public const int ERROR_CODE_ENDLESS_BODY = 0x02;

    public const int ERROR_CODE_TOO_MANY_FIELDS = 0x03;

    public const int ERROR_CODE_TOO_DEEP_FIELD = 0x04;

    public const int ERROR_CODE_TOO_MANY_PARTS = 0x05;

    public static function becauseTooDeepField(int $supported, ?\Throwable $prev = null): self
    {
        $message = \sprintf('A field of the request body is nested deeper than available %d levels', $supported);

        return new self($message, self::ERROR_CODE_TOO_DEEP_FIELD, $prev);
    }

    /**
     * @param int<0, max> $supported
     */
    public static function becauseTooManyParts(int $supported, ?\Throwable $prev = null): self
    {
        $message = \sprintf('Request body exceeds available %d parts', $supported);

        return new self($message, self::ERROR_CODE_TOO_MANY_PARTS, $prev);
    }

    /**
     * @param int<0, max> $supported
     */
    public static function becauseTooManyHeaders(int $supported, ?\Throwable $prev = null): self
    {
        $message = \sprintf('A part of the request body exceeds available %d headers', $supported);

        return new self($message, self::ERROR_CODE_INVALID_BODY, $prev);
    }

    public static function becauseInvalidBody(?\Throwable $prev = null): self
    {
        return new self('Malformed request body', self::ERROR_CODE_INVALID_BODY, $prev);
    }

    public static function becauseBoundaryIsMissing(?\Throwable $prev = null): self
    {
        $message = 'The boundary of the multipart request body is not defined by its content type';

        return new self($message, self::ERROR_CODE_INVALID_BODY, $prev);
    }

    public static function becauseTooManyFields(int $supported, ?\Throwable $prev = null): self
    {
        $message = \sprintf('Request body exceeds available %d fields', $supported);

        return new self($message, self::ERROR_CODE_TOO_MANY_FIELDS, $prev);
    }

    public static function becauseEndlessBody(?\Throwable $prev = null): self
    {
        return new self('Unclosed (endless) request body', self::ERROR_CODE_ENDLESS_BODY, $prev);
    }
}
