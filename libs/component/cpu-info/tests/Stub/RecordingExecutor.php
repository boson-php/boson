<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Stub;

use Boson\Component\Pasm\ExecutorInterface;

/**
 * Records the compiled machine code without executing it, the
 * compiled function returns the given result.
 */
final class RecordingExecutor implements ExecutorInterface
{
    /**
     * @var list<string>
     */
    public private(set) array $code = [];

    public function __construct(
        private readonly int $result = 0,
    ) {}

    public function compile(string $signature, string $code): callable
    {
        $this->code[] = $code;

        return fn(): int => $this->result;
    }
}
