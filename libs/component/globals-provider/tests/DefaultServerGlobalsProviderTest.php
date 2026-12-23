<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\DefaultServerGlobalsProvider;
use Boson\Component\GlobalsProvider\Tests\Stub\FrozenClock;
use Boson\Component\Http\Request;
use Psr\Clock\ClockInterface;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class DefaultServerGlobalsProviderTest
{
    private ClockInterface $clock;

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new \DateTimeImmutable('2024-01-01 12:00:00'));
    }

    public function testCreateWithDefaultDelegate(): void
    {
        $provider = new DefaultServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request());

        Assert::array($globals)->hasKeys(
            'REQUEST_TIME',
            'REQUEST_TIME_FLOAT',
            'REQUEST_METHOD',
            'REQUEST_URI',
            'HTTP_HOST',
        );
    }

    public function testCreateWithCustomDelegate(): void
    {
        $provider = new DefaultServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request());

        Assert::array($globals)->hasKeys(
            'REQUEST_TIME',
            'REQUEST_TIME_FLOAT',
            'REQUEST_METHOD',
            'REQUEST_URI',
            'HTTP_HOST',
        );
    }

    public function testCreateWithCustomClock(): void
    {
        $now = $this->clock->now();

        $provider = new DefaultServerGlobalsProvider(clock: $this->clock);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['REQUEST_TIME'], $now->getTimestamp());
        Assert::same($globals['REQUEST_TIME_FLOAT'], (float) $now->getTimestamp());
    }

    public function testRequestInfo(): void
    {
        $provider = new DefaultServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request(
            method: 'POST',
            url: 'https://example.com/path?query=value',
            headers: ['Host' => 'example.com'],
        ));

        Assert::same($globals['REQUEST_METHOD'], 'POST');
        Assert::same($globals['REQUEST_URI'], '/path?query=value');
        Assert::same($globals['HTTP_HOST'], 'example.com');
    }

    public function testRequestHeaders(): void
    {
        $provider = new DefaultServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request(
            headers: [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Test Browser',
                'X-Custom-Header' => 'custom value',
            ],
        ));

        Assert::same($globals['HTTP_CONTENT_TYPE'], 'application/json');
        Assert::same($globals['HTTP_USER_AGENT'], 'Test Browser');
        Assert::same($globals['HTTP_X_CUSTOM_HEADER'], 'custom value');
    }

    public function testHeaderNameNormalization(): void
    {
        $provider = new DefaultServerGlobalsProvider();

        $globals = $provider->getServerGlobals(new Request(
            headers: [
                'content-type' => 'application/json',
                'User-Agent' => 'Test Browser',
                'x-custom-header' => 'custom value',
            ]
        ));

        Assert::same($globals['HTTP_CONTENT_TYPE'], 'application/json');
        Assert::same($globals['HTTP_USER_AGENT'], 'Test Browser');
        Assert::same($globals['HTTP_X_CUSTOM_HEADER'], 'custom value');
    }
}
