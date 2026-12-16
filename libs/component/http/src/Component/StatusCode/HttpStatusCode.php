<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode;

use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;

/**
 * @template-implements StatusCodeInterface<int<100, 999>>
 */
final readonly class HttpStatusCode implements StatusCodeInterface
{
    use StatusCodeImpl;

    public string $reason;

    public StatusCodeCategoryInterface $category;

    /**
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\Http\Component
     */
    public function __construct(int $code, string $reason)
    {
        self::assertValidCode($code);
        self::assertValidReason($code, $reason);

        $this->code = $code;
        $this->reason = $reason;
        $this->category = StatusCodeCategory::fromHttpStatusCode($code);
    }

    public function __toString(): string
    {
        if ($this->reason === '') {
            return (string) $this->code;
        }

        return \sprintf('%d %s', $this->code, $this->reason);
    }
}
