<?php

declare(strict_types=1);

namespace Boson\Component\Http\Static\Tests;

use Boson\Component\Http\Request;
use Boson\Component\Http\Static\FilesystemStaticProvider;
use Boson\Component\Http\Static\Tests\Stub\RecordingMimeTypeDetector;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class FilesystemStaticProviderTest
{
    private string $tempDir;

    #[BeforeTest]
    protected function setUp(): void
    {
        $this->tempDir = __DIR__ . '/temp/test-' . \uniqid();
        \mkdir($this->tempDir);
    }

    public function testCreateWithSingleRoot(): void
    {
        $provider = new FilesystemStaticProvider($this->tempDir);

        Assert::instanceOf($provider, FilesystemStaticProvider::class);
    }

    public function testCreateWithMultipleRoots(): void
    {
        $root1 = $this->tempDir . '/root1';
        $root2 = $this->tempDir . '/root2';
        \mkdir($root1);
        \mkdir($root2);

        $provider = new FilesystemStaticProvider([$root1, $root2]);

        Assert::instanceOf($provider, FilesystemStaticProvider::class);
    }

    public function testFindFileInSingleRoot(): void
    {
        $file = $this->tempDir . '/test.html';
        \file_put_contents($file, '<html>Test</html>');

        $provider = new FilesystemStaticProvider($this->tempDir);
        $request = new Request(url: 'http://example.com/test.html');

        $response = $provider->findFileByRequest($request);

        Assert::notNull($response);
        Assert::same($response->body, '<html>Test</html>');
        Assert::same($response->headers->first('content-type'), 'text/html; charset=utf-8');
    }

    public function testFindFileInMultipleRoots(): void
    {
        $root1 = $this->tempDir . '/root1';
        $root2 = $this->tempDir . '/root2';
        \mkdir($root1);
        \mkdir($root2);

        \file_put_contents($root1 . '/test.html', '<html>Root1</html>');
        \file_put_contents($root2 . '/test.html', '<html>Root2</html>');

        $provider = new FilesystemStaticProvider([$root1, $root2]);
        $request = new Request(url: 'http://example.com/test.html');

        $response = $provider->findFileByRequest($request);

        Assert::notNull($response);
        Assert::same($response->body, '<html>Root1</html>');
    }

    public function testFindFileWithCustomMimeTypeDetector(): void
    {
        $file = $this->tempDir . '/test.xyz';
        \file_put_contents($file, 'Test content');

        $mimeDetector = new RecordingMimeTypeDetector('application/xyz');

        $provider = new FilesystemStaticProvider($this->tempDir, $mimeDetector);
        $request = new Request(url: 'http://example.com/test.xyz');

        $response = $provider->findFileByRequest($request);

        Assert::notNull($response);
        Assert::same($response->body, 'Test content');
        Assert::same($response->headers->first('content-type'), 'application/xyz');
    }

    public function testFindNonExistentFile(): void
    {
        $provider = new FilesystemStaticProvider($this->tempDir);
        $request = new Request(url: 'http://example.com/nonexistent.html');

        $response = $provider->findFileByRequest($request);

        Assert::null($response);
    }

    public function testFindFileWithInvalidUrl(): void
    {
        $provider = new FilesystemStaticProvider($this->tempDir);
        $request = new Request(url: 'http://example.com');

        $response = $provider->findFileByRequest($request);

        Assert::null($response);
    }
}
