<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests;

use Boson\Component\Pasm\Executor;
use Boson\Component\Pasm\Tests\Stub\MachineCode;
use FFI\ParserException;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * Executes the real machine code using the driver of the current
 * operating system, the code is provided for x86-64 and AArch64.
 */
#[Test]
final class ExecutionTest
{
    #[BeforeTest]
    public function requireSupportedArchitecture(): void
    {
        if (MachineCode::getArchitecture() === null) {
            throw new SkipTest(\sprintf('No test machine code for the "%s" CPU', \php_uname('m')));
        }
    }

    public function testCodeIsExecuted(): void
    {
        $function = new Executor()->compile('int32_t(*)()', MachineCode::returnConstant(42));

        Assert::same($function(), 42);
    }

    public function testVoidFunctionIsExecuted(): void
    {
        $function = new Executor()->compile('void(*)()', MachineCode::return());

        Assert::null($function());
    }

    public function testArgumentIsPassed(): void
    {
        $function = new Executor()->compile('int32_t(*)(int32_t)', MachineCode::returnArgument());

        Assert::same($function(7), 7);
        Assert::same($function(-100500), -100500);
        Assert::same($function(0x7FFF_FFFF), 0x7FFF_FFFF);
    }

    public function testSeveralArgumentsArePassed(): void
    {
        $function = new Executor()->compile('int32_t(*)(int32_t, int32_t)', MachineCode::returnSum());

        Assert::same($function(40, 2), 42);
        Assert::same($function(-50, 8), -42);
    }

    public function test64BitArgumentIsPassed(): void
    {
        $function = new Executor()->compile('int64_t(*)(int64_t)', MachineCode::return64BitArgument());

        Assert::same($function(0x1_0000_0001), 0x1_0000_0001);
        Assert::same($function(\PHP_INT_MIN), \PHP_INT_MIN);
    }

    public function testFloatingPointArgumentIsPassed(): void
    {
        $function = new Executor()->compile('double(*)(double)', MachineCode::return());

        Assert::same($function(3.14), 3.14);
    }

    public function testCodeLargerThanPageIsExecuted(): void
    {
        $code = MachineCode::withPadding(MachineCode::returnConstant(42), 3 * 4096);

        $function = new Executor()->compile('int32_t(*)()', $code);

        Assert::same($function(), 42);
    }

    public function testFunctionIsCalledRepeatedly(): void
    {
        $function = new Executor()->compile('int32_t(*)(int32_t)', MachineCode::returnArgument());

        for ($i = 0; $i < 10_000; ++$i) {
            if ($function($i) !== $i) {
                Assert::fail(\sprintf('Call #%d returned an unexpected result', $i));
            }
        }

        Assert::true(true);
    }

    public function testManyFunctionsAreAliveAtOnce(): void
    {
        $executor = new Executor();
        $functions = [];

        for ($i = 0; $i < 64; ++$i) {
            $functions[$i] = $executor->compile('int32_t(*)()', MachineCode::returnConstant($i));
        }

        foreach ($functions as $expected => $function) {
            Assert::same($function(), $expected);
        }
    }

    public function testFunctionsAreIndependent(): void
    {
        $executor = new Executor();

        $first = $executor->compile('int32_t(*)()', MachineCode::returnConstant(42));
        $second = $executor->compile('int32_t(*)()', MachineCode::returnConstant(7));

        unset($first);
        \gc_collect_cycles();

        Assert::same($second(), 7);
    }

    /**
     * Regression: the memory of the function was released along with the
     * executor, so the call after the GC crashed the process.
     */
    public function testFunctionOutlivesExecutor(): void
    {
        $function = new Executor()->compile('int32_t(*)()', MachineCode::returnConstant(42));

        \gc_collect_cycles();

        Assert::same($function(), 42);
    }

    /**
     * A failed release of the function memory is reported as a warning.
     */
    public function testReleasedFunctionsAreUnmappedWithoutWarnings(): void
    {
        $executor = new Executor();
        $warnings = [];

        \set_error_handler(static function (int $_, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            for ($i = 0; $i < 100; ++$i) {
                $function = $executor->compile('int32_t(*)()', MachineCode::returnConstant(42));

                Assert::same($function(), 42);

                unset($function);
            }

            \gc_collect_cycles();
        } finally {
            \restore_error_handler();
        }

        Assert::same($warnings, []);
    }

    public function testInvalidSignatureIsRejected(): never
    {
        Expect::exception(ParserException::class);

        new Executor()->compile('not a type', MachineCode::returnConstant(42));
    }
}
