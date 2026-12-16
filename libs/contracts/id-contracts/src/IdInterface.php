<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

use Boson\Contracts\ValueObject\ValueObjectInterface;

/**
 * Representation of an identifier of any kind.
 */
interface IdInterface extends ValueObjectInterface, \Stringable
{
    /**
     * A string representation of identifier
     */
    public function __toString(): string;
}
