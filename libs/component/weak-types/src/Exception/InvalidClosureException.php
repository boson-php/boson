<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Exception;

/**
 * Occurs in case of the closure cannot be converted to the weak one.
 */
final class InvalidClosureException extends \InvalidArgumentException
{
    public static function becauseParameterIsPassedByReference(string $parameter): self
    {
        return new self(\sprintf(
            'Cannot convert the closure, its parameter $%s is passed by reference',
            $parameter,
        ));
    }

    public static function becauseResultIsReturnedByReference(): self
    {
        return new self('Cannot convert the closure, its result is returned by reference');
    }

    public static function becauseVariableIsCapturedByReference(string $variable): self
    {
        return new self(\sprintf(
            'Cannot convert the closure, its variable $%s is captured by reference',
            $variable,
        ));
    }

    public static function becauseClosureHasStaticVariables(): self
    {
        return new self('Cannot convert the closure, it has the static variables');
    }
}
