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

        $globals = $provider->getServerGlobals(new Request());

        Assert::blank($globals);
    }

    public function testCreateWithSingleProvider(): void
    {
        $recordingProvider = new RecordingServerGlobalsProvider([
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
        ]);

        $provider = new CompoundServerGlobalsProvider([$recordingProvider]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['SERVER_NAME'], 'example.com');
        Assert::same($globals['SERVER_PORT'], '8080');
    }

    public function testCreateWithMultipleProviders(): void
    {
        $recordingProvider1 = new RecordingServerGlobalsProvider([
            'SERVER_NAME' => 'example.com',
            'SERVER_PORT' => '8080',
        ]);

        $recordingProvider2 = new RecordingServerGlobalsProvider([
            'DOCUMENT_ROOT' => '/var/www',
            'SERVER_SOFTWARE' => 'Test Server',
        ]);

        $provider = new CompoundServerGlobalsProvider([$recordingProvider1, $recordingProvider2]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['SERVER_NAME'], 'example.com');
        Assert::same($globals['SERVER_PORT'], '8080');
        Assert::same($globals['DOCUMENT_ROOT'], '/var/www');
        Assert::same($globals['SERVER_SOFTWARE'], 'Test Server');
    }

    public function testProviderOrderMatters(): void
    {
        $recordingProvider1 = new RecordingServerGlobalsProvider([
            'SERVER_NAME' => 'first.com',
        ]);

        $recordingProvider2 = new RecordingServerGlobalsProvider([
            'SERVER_NAME' => 'second.com',
        ]);

        $provider = new CompoundServerGlobalsProvider([$recordingProvider1, $recordingProvider2]);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['SERVER_NAME'], 'second.com');
    }

    public function testCreateWithIterableProviders(): void
    {
        $recordingProvider1 = new RecordingServerGlobalsProvider(['KEY1' => 'value1']);
        $recordingProvider2 = new RecordingServerGlobalsProvider(['KEY2' => 'value2']);

        $providers = new \ArrayIterator([$recordingProvider1, $recordingProvider2]);
        $provider = new CompoundServerGlobalsProvider($providers);

        $globals = $provider->getServerGlobals(new Request());

        Assert::same($globals['KEY1'], 'value1');
        Assert::same($globals['KEY2'], 'value2');
    }

    public function testRequestIsPassedToAllProviders(): void
    {
        $request = new Request(
            method: 'POST',
            url: 'https://example.com/path',
            headers: ['Host' => 'example.com'],
        );

        $recordingProvider1 = new RecordingServerGlobalsProvider(['KEY1' => 'value1']);
        $recordingProvider2 = new RecordingServerGlobalsProvider(['KEY2' => 'value2']);

        $provider = new CompoundServerGlobalsProvider([$recordingProvider1, $recordingProvider2]);

        $provider->getServerGlobals($request);

        Assert::same($recordingProvider1->requests, [$request]);
        Assert::same($recordingProvider2->requests, [$request]);
    }
}
