<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Exception;

use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;

/**
 * Occurs in case of the URI component cannot be created from the
 * passed string.
 */
final class InvalidUriComponentException extends \InvalidArgumentException implements
    InvalidUriComponentExceptionInterface
{
    public static function becausePathContainsDelimiter(string $delimiter): self
    {
        return new self(\sprintf(
            'A path cannot contain the "%s" delimiter, it must be percent-encoded',
            $delimiter,
        ));
    }

    public static function becauseQueryContainsDelimiter(string $delimiter): self
    {
        return new self(\sprintf(
            'A query cannot contain the "%s" delimiter, it must be percent-encoded',
            $delimiter,
        ));
    }
}
