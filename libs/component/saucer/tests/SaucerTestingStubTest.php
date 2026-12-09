<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\SaucerTestingStub;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class SaucerTestingStubTest
{
    public function testNotHandledMethodFails(): never
    {
        $stub = new SaucerTestingStub();

        Expect::exception(\BadMethodCallException::class)
            ->withMessageContaining('saucer_window_show');

        $stub->saucer_window_show();
    }

    public function testDefaultMethodReceivesArgumentsAndReturnsResult(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_set_title', static fn(string $title): string => 'title: ' . $title);

        Assert::same($stub->saucer_window_set_title('Boson'), 'title: Boson');
    }

    public function testDefaultMethodWithoutCallbackReturnsNull(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_show');

        Assert::null($stub->saucer_window_show());
    }

    public function testDefaultMethodIsCalledRepeatedly(): void
    {
        $stub = new SaucerTestingStub();
        $calls = 0;

        $stub->addDefaultMethod('saucer_window_show', static function () use (&$calls): void {
            ++$calls;
        });

        $stub->saucer_window_show();
        $stub->saucer_window_show();

        Assert::same($calls, 2);
    }

    public function testMethodCallIsHandledOnce(): never
    {
        $stub = new SaucerTestingStub();

        $stub->onMethodCall('saucer_window_show', static fn(): int => 42);

        Assert::same($stub->saucer_window_show(), 42);

        Expect::exception(\BadMethodCallException::class);

        $stub->saucer_window_show();
    }

    public function testMethodCallOverridesDefaultMethodOnce(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_visible', static fn(): bool => false);
        $stub->onMethodCall('saucer_window_visible', static fn(): bool => true);

        Assert::true($stub->saucer_window_visible());
        Assert::false($stub->saucer_window_visible());
    }

    public function testFailedMethodCallIsHandledOnce(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_visible', static fn(): bool => false);
        $stub->onMethodCall('saucer_window_visible', static function (): never {
            throw new \RuntimeException('failed');
        });

        try {
            $stub->saucer_window_visible();
        } catch (\RuntimeException) {
        }

        Assert::false($stub->saucer_window_visible());
    }

    public function testMethodCallRegisteredFromHandlerIsKept(): void
    {
        $stub = new SaucerTestingStub();

        $stub->onMethodCall('saucer_window_show', static function () use ($stub): int {
            $stub->onMethodCall('saucer_window_show', static fn(): int => 2);

            return 1;
        });

        Assert::same($stub->saucer_window_show(), 1);
        Assert::same($stub->saucer_window_show(), 2);
    }
}
