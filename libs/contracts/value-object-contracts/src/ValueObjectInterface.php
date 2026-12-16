<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject;

interface ValueObjectInterface
{
    public function equals(mixed $other): bool;
}
