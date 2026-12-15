<?php

declare(strict_types=1);

namespace Boson\Component\Http\Exception;

use Boson\Contracts\Http\Exception\InvalidComponentArgumentExceptionInterface;

abstract class InvalidComponentArgumentException extends \InvalidArgumentException implements
    InvalidComponentArgumentExceptionInterface
{
    /**
     * The length of the invalid value printed in the text of the exception.
     */
    private const int MAX_PRINTED_LENGTH = 64;

    /**
     * Returns the shortened value that is safe to print in the text
     * of the exception, without the raw control characters.
     */
    protected static function escape(string $value): string
    {
        return \addcslashes(\substr($value, 0, self::MAX_PRINTED_LENGTH), "\0..\37\"\177..\377");
    }
}
