<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

final class InvalidStatusCodeException extends InvalidComponentArgumentException
{
    public static function becauseStatusCodeIsOutOfRange(int $code): self
    {
        $message = 'HTTP status code must be a three-digit integer (100-999), but %d given';

        return new self(\sprintf($message, $code));
    }

    /**
     * The reason phrase is not printed, since the invalid one may contain
     * the control characters (like the terminal escape sequences).
     */
    public static function becauseReasonPhraseIsInvalid(int $code): self
    {
        $message = 'The reason phrase of the HTTP status code %d contains the characters prohibited by RFC 9110';

        return new self(\sprintf($message, $code));
    }

    public static function becauseStatusCodeIsBuiltIn(int $code): self
    {
        $message = 'HTTP status code %d is predefined, use the StatusCode::of() to get it';

        return new self(\sprintf($message, $code));
    }

    public static function becauseStatusCodeIsNotRedirection(int $code): self
    {
        $message = 'HTTP status code of the redirect must be a redirection (3xx) one, but %d given';

        return new self(\sprintf($message, $code));
    }
}
