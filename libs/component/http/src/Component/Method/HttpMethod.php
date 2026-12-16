<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Method;

use Boson\Contracts\Http\Component\MethodInterface;

final readonly class HttpMethod implements MethodInterface
{
    use MethodImpl;

    public bool $isIdempotent;

    public bool $isSafe;

    /**
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\Http\Component
     */
    public function __construct(string $name, bool $isIdempotent, bool $isSafe)
    {
        $this->name = self::normalizeNameOrFail($name);
        $this->isIdempotent = $isIdempotent;
        $this->isSafe = $isSafe;
    }
}
