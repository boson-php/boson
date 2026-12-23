<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests;

use Boson\Component\Pasm\ExecutorInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testExecutorInterfaceCompatibility(): void
    {
        $executor = new class implements ExecutorInterface {
            public function compile(string $signature, string $code): callable
            {
                return static fn(): null => null;
            }
        };

        Assert::instanceOf($executor, ExecutorInterface::class);
    }
}
