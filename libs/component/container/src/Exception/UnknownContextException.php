<?php

declare(strict_types=1);

namespace Boson\Component\Container\Exception;

final class UnknownContextException extends ContainerException
{
    /**
     * @param list<string> $contexts the names of all known contexts
     */
    public static function becauseContextIsNotDefined(
        string $name,
        string $file,
        array $contexts,
        ?\Throwable $previous = null,
    ): self {
        $message = 'The context "%s" used in "%s" is not defined, known contexts are "%s"';

        return new self(\sprintf($message, $name, $file, \implode('", "', $contexts)), previous: $previous);
    }
}
