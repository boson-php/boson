<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject;

/**
 * @template-covariant T of string = string
 */
interface StringValueObjectInterface extends ValueObjectInterface
{
    /**
     * @return T
     */
    public function toString(): string;
}
