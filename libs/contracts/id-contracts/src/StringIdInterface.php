<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * @template-covariant T of string = string
 *
 * @template-extends StringValueObjectInterface<T>
 */
interface StringIdInterface extends
    StringValueObjectInterface,
    IdInterface
{
    /**
     * The result is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @return T
     */
    public function __toString(): string;
}
