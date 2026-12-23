<?php

declare(strict_types=1);

namespace Boson\Bridge\Http\Tests;

use Boson\Bridge\Http\Tests\Stub\RecordingBodyDecoder;
use Boson\Bridge\Http\Tests\Stub\RecordingServerGlobalsProvider;
use Boson\Bridge\Http\Tests\Stub\TestHttpAdapter;
use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Component\Http\Body\BodyDecoderInterface;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Test;

#[Test]
final class HttpAdapterTest
{
    public function testConstructorUsesDefaults(): void
    {
        $adapter = $this->createTestAdapter();

        Assert::instanceOf($this->getProperty($adapter, 'server'), ServerGlobalsProviderInterface::class);
        Assert::instanceOf($this->getProperty($adapter, 'post'), BodyDecoderInterface::class);
    }

    public function testConstructorUsesCustomDependencies(): void
    {
        $server = new RecordingServerGlobalsProvider();
        $body = new RecordingBodyDecoder();
        $adapter = $this->createTestAdapter($server, $body);

        Assert::same($this->getProperty($adapter, 'server'), $server);
        Assert::same($this->getProperty($adapter, 'post'), $body);
    }

    public function testGetDecodedBodyDelegatesToBodyDecoder(): void
    {
        $request = new Request(url: 'https://example.com/foo');
        $body = new RecordingBodyDecoder(['foo' => 'bar']);

        $adapter = $this->createTestAdapter(null, $body);

        Assert::same($adapter->callGetDecodedBody($request), ['foo' => 'bar']);
        Assert::same($body->requests, [$request]);
    }

    public function testGetServerParametersDelegatesToProvider(): void
    {
        $request = new Request(url: 'https://example.com/foo');
        $server = new RecordingServerGlobalsProvider(['X-FOO' => 'bar']);

        $adapter = $this->createTestAdapter($server);

        Assert::same($adapter->callGetServerParameters($request), ['X-FOO' => 'bar']);
        Assert::same($server->requests, [$request]);
    }

    public function testGetQueryParametersParsesQueryString(): void
    {
        $request = new Request(url: 'https://example.com/foo?bar=baz&arr[]=1&arr[]=2');
        $adapter = $this->createTestAdapter();

        $result = $adapter->callGetQueryParameters($request);

        Assert::same($result, ['bar' => 'baz', 'arr' => ['1', '2']]);
    }

    public function testGetQueryParametersReturnsEmptyArrayForEmptyQuery(): void
    {
        $request = new Request(url: 'https://example.com/foo');
        $adapter = $this->createTestAdapter();

        $result = $adapter->callGetQueryParameters($request);

        Assert::same($result, []);
    }

    private function createTestAdapter(
        ?ServerGlobalsProviderInterface $server = null,
        ?BodyDecoderInterface $body = null
    ): TestHttpAdapter {
        return new TestHttpAdapter($server, $body);
    }

    private function getProperty(object $object, string $property): mixed
    {
        return new \ReflectionProperty($object, $property)
            ->getValue($object);
    }
}
