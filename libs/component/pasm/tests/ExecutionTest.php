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

    public function testSeveralArgumentsArePassed(): void
    {
        $function = new Executor()->compile('int32_t(*)(int32_t, int32_t)', MachineCode::returnSum());

        Assert::same($function(40, 2), 42);
        Assert::same($function(-50, 8), -42);
    }

    public function testCodeLargerThanPageIsExecuted(): void
    {
        $code = MachineCode::withPadding(MachineCode::returnConstant(42), 3 * 4096);

        $function = new Executor()->compile('int32_t(*)()', $code);

        Assert::same($function(), 42);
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
     * Regression: the memory of the function, which is not stored in a
     * variable, was released before the call, so the process crashed.
     */
    public function testTemporaryFunctionIsExecuted(): void
    {
        $executor = new Executor();
        $code = MachineCode::returnConstant(42);

        Assert::same($executor->compile('int32_t(*)()', $code)(), 42);
        Assert::same(\call_user_func($executor->compile('int32_t(*)()', $code)), 42);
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
