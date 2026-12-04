<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject;

/**
 * Provides contract for system value objects.
 */
interface ValueObjectInterface
{
    /**
     * Checks if the current value is equal to another value object.
     *
     * @param mixed $other the value to compare with
     */
    public function equals(mixed $other): bool;
}
