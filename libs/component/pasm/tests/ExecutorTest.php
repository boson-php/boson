<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests;

use Boson\Component\Pasm\Driver\BSDDriver;
use Boson\Component\Pasm\Driver\LinuxDriver;
use Boson\Component\Pasm\Driver\MacOSDriver;
use Boson\Component\Pasm\Driver\WindowsDriver;
use Boson\Component\Pasm\Exception\NoAvailableDriverException;
use Boson\Component\Pasm\Executor;
use Boson\Component\Pasm\Tests\Stub\TestingDriver;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class ExecutorTest
{
    public function testFirstSupportedDriverIsUsed(): void
    {
        $unsupported = new TestingDriver(isSupported: false);
        $first = new TestingDriver(isSupported: true);
        $second = new TestingDriver(isSupported: true);

        $function = new Executor([$unsupported, $first, $second])
            ->compile('int32_t(*)()', "\xC3");

        Assert::same($function(), "\xC3");
        Assert::same($unsupported->compiled, []);
        Assert::same($first->compiled, [['int32_t(*)()', "\xC3"]]);
        Assert::same($second->compiled, []);
    }

    public function testDriversAreAcceptedAsIterator(): void
    {
        $driver = new TestingDriver(isSupported: true);

        new Executor(new \ArrayIterator([$driver]))
            ->compile('void(*)()', "\xC3");

        Assert::count($driver->compiled, 1);
    }

    public function testNoSupportedDriverIsRejected(): never
    {
        $executor = new Executor([new TestingDriver(isSupported: false)]);

        Expect::exception(NoAvailableDriverException::class);

        $executor->compile('void(*)()', "\xC3");
    }

    public function testEmptyDriverListIsRejected(): never
    {
        Expect::exception(NoAvailableDriverException::class);

        new Executor([])->compile('void(*)()', "\xC3");
    }

    public function testExactlyOneDefaultDriverSupportsCurrentOperatingSystem(): void
    {
        $supported = [];

        foreach ([new WindowsDriver(), new LinuxDriver(), new MacOSDriver(), new BSDDriver()] as $driver) {
            if ($driver->isSupported) {
                $supported[] = $driver::class;
            }
        }

        $expected = match (\PHP_OS_FAMILY) {
            'Windows' => [WindowsDriver::class],
            'Linux' => [LinuxDriver::class],
            'Darwin' => [MacOSDriver::class],
            'BSD' => [BSDDriver::class],
            default => [],
        };

        Assert::same($supported, $expected);
    }

    public function testNoDriverErrorMentionsOperatingSystem(): never
    {
        Expect::exception(NoAvailableDriverException::class)
            ->withMessageContaining(\PHP_OS_FAMILY);

        new Executor([])->compile('void(*)()', "\xC3");
    }
}
