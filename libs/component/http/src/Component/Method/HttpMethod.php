<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Method;

use Boson\Contracts\Http\Component\MethodInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
final readonly class HttpMethod implements MethodInterface
{
    use MethodImpl;

    public function __construct(string $name, bool $isIdempotent, bool $isSafe)
    {
        $this->name = self::normalizeName($name);
        $this->isIdempotent = $isIdempotent;
        $this->isSafe = $isSafe;
    }
}
