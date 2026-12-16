<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject;

/**
 * @template-covariant T of int = int
 */
interface IntValueObjectInterface extends ValueObjectInterface
{
    /**
     * @return T
     */
    public function toInteger(): int;
}
