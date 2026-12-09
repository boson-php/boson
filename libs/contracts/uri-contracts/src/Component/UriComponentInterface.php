<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * @template-covariant T of string = string
 *
 * @template-extends StringValueObjectInterface<T>
 */
interface UriComponentInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Returns a string representation of the component.
     *
     * The result is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @return T
     */
    public function __toString(): string;
}
