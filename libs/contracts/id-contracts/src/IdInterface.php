<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

use Boson\Contracts\ValueObject\ValueObjectInterface;

interface IdInterface extends ValueObjectInterface, \Stringable
{
    public function __toString(): string;
}
