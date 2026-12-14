<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode;

use Boson\Contracts\Http\Component\StatusCodeInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
final readonly class HttpStatusCode implements StatusCodeInterface
{
    use StatusCodeImpl;

    public function __construct(int $code, string $reason)
    {
        $this->code = self::assertCode($code);
        $this->reason = self::assertReason($code, $reason);
        $this->category = StatusCodeCategory::tryFromHttpStatusCode($code);
    }
}
