<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Driver;

use Boson\Component\Pasm\Exception\InternalErrorException;
use Boson\Component\Pasm\Tests\Stub\TestingMemory;
use Boson\Component\Pasm\Tests\Stub\TestingMemoryDriver;
use FFI\ParserException;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class MemoryDriverTest
{
    private const string CODE = "\x01\x02\x03";

    public function testCodeIsCopiedBeforeProtection(): void
    {
        $memory = new TestingMemory();

        new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);

        Assert::same($memory->calls, ['allocate(3)', 'protect(3)', 'release(3)']);
        Assert::same($memory->protectedCode, [self::CODE]);
    }

    public function testAllocationFailureIsPropagated(): void
    {
        $memory = new TestingMemory(failAllocation: true);

        self::assertThrows(InternalErrorException::class, static function () use ($memory): void {
            new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);
        });

        Assert::same($memory->calls, ['allocate(3)']);
    }

    public function testProtectionFailureReleasesMemory(): void
    {
        $memory = new TestingMemory(failProtection: true);

        self::assertThrows(InternalErrorException::class, static function () use ($memory): void {
            new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);
        });

        Assert::same($memory->calls, ['allocate(3)', 'protect(3)', 'release(3)']);
        Assert::same($memory->released, $memory->allocated);
    }

    /**
     * @param non-empty-string $signature
     */
    #[DataSet(['not a type'], 'syntax error')]
    #[DataSet(['int32_t'], 'scalar')]
    #[DataSet(['int32_t*'], 'pointer to a scalar')]
    #[DataSet(['int32_t(**)()'], 'pointer to a function pointer')]
    public function testInvalidSignatureReleasesMemory(string $signature): void
    {
        $memory = new TestingMemory();

        self::assertThrows(ParserException::class, static function () use ($memory, $signature): void {
            new TestingMemoryDriver($memory)->compile($signature, self::CODE);
        });

        Assert::same($memory->calls, ['allocate(3)', 'protect(3)', 'release(3)']);
        Assert::same($memory->released, $memory->allocated);
    }

    public function testMemoryIsNotReleasedWhileFunctionIsAlive(): void
    {
        $memory = new TestingMemory();

        $function = new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);
        \gc_collect_cycles();

        Assert::same($memory->released, []);
        Assert::notNull($function);
    }

    public function testMemoryIsReleasedWithFunction(): void
    {
        $memory = new TestingMemory();

        $function = new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);

        unset($function);

        Assert::same($memory->released, $memory->allocated);
        Assert::same(\array_slice($memory->calls, -1), ['release(3)']);
    }

    public function testFunctionOutlivesDriver(): void
    {
        $memory = new TestingMemory();
        $driver = new TestingMemoryDriver($memory);

        $function = $driver->compile('void(*)()', self::CODE);

        unset($driver);
        \gc_collect_cycles();

        Assert::same($memory->released, []);

        unset($function);

        Assert::same($memory->released, $memory->allocated);
    }

    public function testEachFunctionIsReleasedSeparately(): void
    {
        $memory = new TestingMemory();
        $driver = new TestingMemoryDriver($memory);

        $first = $driver->compile('void(*)()', self::CODE);
        $second = $driver->compile('void(*)()', self::CODE);

        unset($first);

        Assert::same($memory->released, [$memory->allocated[0]]);

        unset($second);

        Assert::same($memory->released, $memory->allocated);
    }

    public function testReleaseFailureIsReportedAsWarning(): void
    {
        $memory = new TestingMemory(failRelease: true);

        $warnings = self::collectWarnings(static function () use ($memory): void {
            $function = new TestingMemoryDriver($memory)->compile('void(*)()', self::CODE);

            unset($function);
        });

        Assert::count($warnings, 1);
        Assert::string($warnings[0])->contains('release failed');
        Assert::string($warnings[0])->contains('leaked');
    }

    public function testReleaseFailureDoesNotHideCompilationError(): void
    {
        $memory = new TestingMemory(failRelease: true);

        $warnings = self::collectWarnings(static function () use ($memory): void {
            self::assertThrows(ParserException::class, static function () use ($memory): void {
                new TestingMemoryDriver($memory)->compile('not a type', self::CODE);
            });
        });

        Assert::count($warnings, 1);
    }

    /**
     * @param class-string<\Throwable> $class
     */
    private static function assertThrows(string $class, \Closure $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            Assert::instanceOf($e, $class);

            return;
        }

        Assert::fail(\sprintf('Exception %s was not thrown', $class));
    }

    /**
     * @return list<string>
     */
    private static function collectWarnings(\Closure $action): array
    {
        $warnings = [];

        \set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            if ($level === \E_USER_WARNING) {
                $warnings[] = $message;
            }

            return true;
        });

        try {
            $action();
        } finally {
            \restore_error_handler();
        }

        return $warnings;
    }
}
