<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Exception;

final class ObjectReleasedException extends \RuntimeException
{
    public static function becauseClosureObjectIsReleased(string $type): self
    {
        return new self(\sprintf(
            'Cannot call the closure, its bound instance of %s has already been released',
            $type,
        ));
    }
}
