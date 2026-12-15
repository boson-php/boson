<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\CompoundServerGlobalsProvider;
use Boson\Component\GlobalsProvider\Tests\Stub\RecordingServerGlobalsProvider;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Test;

#[Test]
final class CompoundServerGlobalsProviderTest
{
    public function testCreateWithEmptyProviders(): void
    {
        $provider = new CompoundServerGlobalsProvider([]);

        Assert::same($provider->getServerGlobals(new Request()), []);
    }

    public function testCreateWithSingleProvider(): void
    {
        $provider = new CompoundServerGlobalsProvider([
            new RecordingServerGlobalsProvider([
                'SERVER_NAME' => 'example.com',
                'SERVER_PORT' => '8080',
            ]),
        ]);

        Assert::same($provider->getServerGlobals(new Request()), [
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
        ]);
    }

    public function testCreateWithMultipleProviders(): void
    {
        $provider = new CompoundServerGlobalsProvider([
            new RecordingServerGlobalsProvider([
                'SERVER_NAME' => 'example.com',
                'SERVER_PORT' => '8080',
            ]),
            new RecordingServerGlobalsProvider([
                'DOCUMENT_ROOT' => '/var/www',
                'SERVER_SOFTWARE' => 'Test Server',
            ]),
        ]);

        Assert::same($provider->getServerGlobals(new Request()), [
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
            'DOCUMENT_ROOT' => '/var/www',
            'SERVER_SOFTWARE' => 'Test Server',
        ]);
    }

    public function testProviderOrderMatters(): void
    {
        $provider = new CompoundServerGlobalsProvider([
            new RecordingServerGlobalsProvider(['SERVER_NAME' => 'first.com']),
            new RecordingServerGlobalsProvider(['SERVER_NAME' => 'second.com']),
        ]);

        Assert::same($provider->getServerGlobals(new Request()), [
            'SERVER_NAME' => 'second.com',
        ]);
    }

    /**
     * PHP casts an integer-like key to an integer one.
     */
    public function testNumericKeyIsOverridden(): void
    {
        $provider = new CompoundServerGlobalsProvider([
            new RecordingServerGlobalsProvider(['NAME' => 'first', '5' => 'first']),
            new RecordingServerGlobalsProvider(['5' => 'second']),
        ]);

        Assert::same($provider->getServerGlobals(new Request()), [
            'NAME' => 'first',
            5 => 'second',
        ]);
    }

    /**
     * The keys of the providers (like the keys of a generator)
     * do not affect the providers and their order.
     */
    public function testCreateWithIterableProviders(): void
    {
        $providers = (static function (): \Generator {
            yield 'key' => new RecordingServerGlobalsProvider(['KEY1' => 'value1']);
            yield 'key' => new RecordingServerGlobalsProvider(['KEY2' => 'value2']);
        })();

        $provider = new CompoundServerGlobalsProvider($providers);

        Assert::same($provider->getServerGlobals(new Request()), [
            'KEY1' => 'value1',
            'KEY2' => 'value2',
        ]);
    }

    public function testRequestIsPassedToAllProviders(): void
    {
        $request = new Request(method: 'POST', url: 'https://example.com/path');

        $first = new RecordingServerGlobalsProvider();
        $second = new RecordingServerGlobalsProvider();

        new CompoundServerGlobalsProvider([$first, $second])
            ->getServerGlobals($request);

        Assert::same($first->requests, [$request]);
        Assert::same($second->requests, [$request]);
    }
}
