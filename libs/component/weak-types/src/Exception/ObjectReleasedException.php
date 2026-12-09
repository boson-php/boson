<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Exception;

/**
 * Occurs in case of the weakly referenced object has already been released.
 */
final class ObjectReleasedException extends \RuntimeException
{
    /**
     * @param string $type the type of the released object,
     *        see {@see \get_debug_type()}
     */
    public static function becauseClosureObjectIsReleased(string $type): self
    {
        return new self(\sprintf(
            'Cannot call the closure, its bound instance of %s has already been released',
            $type,
        ));
    }
}
