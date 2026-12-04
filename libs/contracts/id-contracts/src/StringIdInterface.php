<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of all string-like identifiers.
 *
 * @template-covariant T of string = string
 *
 * @template-extends StringValueObjectInterface<T>
 */
interface StringIdInterface extends
    StringValueObjectInterface,
    IdInterface
{
    /**
     * Returns a string representation of the identifier.
     *
     * The result is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @return T
     */
    public function __toString(): string;
}
