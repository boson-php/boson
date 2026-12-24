<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\SaucerTestingStub;
use FFI\CData;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class SaucerTestingStubTest
{
    private CData $window;

    #[BeforeTest]
    public function createWindow(): void
    {
        /** @var CData */
        $this->window = \FFI::cdef()->new('int');
    }

    public function testNotHandledMethodFails(): never
    {
        $stub = new SaucerTestingStub();

        Expect::exception(\BadMethodCallException::class)
            ->withMessage(
                'Call to non-handled method saucer_window_show(), register its handler '
                    . 'using addDefaultMethod(\'saucer_window_show\') or onMethodCall(\'saucer_window_show\')',
            );

        $stub->saucer_window_show($this->window);
    }

    public function testDefaultMethodReceivesArguments(): void
    {
        $stub = new SaucerTestingStub();
        $received = [];

        $stub->addDefaultMethod('saucer_window_set_title', static function (mixed ...$args) use (&$received): void {
            $received = $args;
        });

        $stub->saucer_window_set_title($this->window, 'Boson');

        Assert::same($received, [$this->window, 'Boson']);
    }

    public function testDefaultMethodReturnsResult(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_decorations', static fn(): int => 2);

        Assert::same($stub->saucer_window_decorations($this->window), 2);
    }

    public function testDefaultMethodWithoutCallbackHandlesVoidMethod(): void
    {
        $stub = new SaucerTestingStub();
        $stub->addDefaultMethod('saucer_window_show');

        $stub->saucer_window_show($this->window);

        Assert::true(true);
    }

    public function testDefaultMethodWithoutCallbackHandlesNullableMethod(): void
    {
        $stub = new SaucerTestingStub();
        $stub->addDefaultMethod('saucer_window_new');

        Assert::null($stub->saucer_window_new($this->window, $this->window));
    }

    public function testInvalidResultIsRejected(): never
    {
        $stub = new SaucerTestingStub();
        $stub->addDefaultMethod('saucer_window_visible');

        Expect::exception(\TypeError::class)
            ->withMessageContaining('SaucerTestingStub::saucer_window_visible(): Return value must be of type bool, null returned');

        $stub->saucer_window_visible($this->window);
    }

    public function testDefaultMethodIsCalledRepeatedly(): void
    {
        $stub = new SaucerTestingStub();
        $calls = 0;

        $stub->addDefaultMethod('saucer_window_show', static function () use (&$calls): void {
            ++$calls;
        });

        $stub->saucer_window_show($this->window);
        $stub->saucer_window_show($this->window);

        Assert::same($calls, 2);
    }

    public function testMethodCallIsHandledOnce(): never
    {
        $stub = new SaucerTestingStub();

        $stub->onMethodCall('saucer_window_decorations', static fn(): int => 1);

        Assert::same($stub->saucer_window_decorations($this->window), 1);

        Expect::exception(\BadMethodCallException::class);

        $stub->saucer_window_decorations($this->window);
    }

    public function testMethodCallOverridesDefaultMethodOnce(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_visible', static fn(): bool => false);
        $stub->onMethodCall('saucer_window_visible', static fn(): bool => true);

        Assert::true($stub->saucer_window_visible($this->window));
        Assert::false($stub->saucer_window_visible($this->window));
    }

    public function testFailedMethodCallIsHandledOnce(): void
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('saucer_window_visible', static fn(): bool => false);
        $stub->onMethodCall('saucer_window_visible', static function (): never {
            throw new \RuntimeException('failed');
        });

        try {
            $stub->saucer_window_visible($this->window);
        } catch (\RuntimeException) {
        }

        Assert::false($stub->saucer_window_visible($this->window));
    }

    public function testMethodCallRegisteredFromHandlerIsKept(): void
    {
        $stub = new SaucerTestingStub();

        $stub->onMethodCall('saucer_window_decorations', static function () use ($stub): int {
            $stub->onMethodCall('saucer_window_decorations', static fn(): int => 2);

            return 1;
        });

        Assert::same($stub->saucer_window_decorations($this->window), 1);
        Assert::same($stub->saucer_window_decorations($this->window), 2);
    }
}
