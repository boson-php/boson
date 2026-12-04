<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject;

/**
 * Represents string value object types.
 *
 * @template-covariant T of string = string
 */
interface StringValueObjectInterface extends ValueObjectInterface
{
    /**
     * Returns inner string value of the value object type.
     *
     * @return T
     */
    public function toString(): string;
}
