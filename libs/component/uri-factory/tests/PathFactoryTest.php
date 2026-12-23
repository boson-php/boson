<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Factory\Component\UriPathFactory;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class PathFactoryTest
{
    private UriPathFactory $factory;

    #[BeforeTest]
    protected function createPathFactory(): void
    {
        $this->factory = new UriPathFactory();
    }

    public function testCreatePathFromStringWithSimplePath(): void
    {
        $path = $this->factory->createPathFromString('/api/v1');

        Assert::same($path->toString(), '/api/v1');
    }

    public function testCreatePathFromStringWithEmptyPath(): void
    {
        $path = $this->factory->createPathFromString('');

        Assert::same($path->toString(), '');
    }

    public function testCreatePathFromStringWithMultipleDelimiters(): void
    {
        $path = $this->factory->createPathFromString('///a//b///c/');

        Assert::same($path->toString(), '/a/b/c/');
    }

    public function testCreatePathFromStringWithEncodedSegments(): void
    {
        $path = $this->factory->createPathFromString('/foo%20bar/baz');

        Assert::same($path->toString(), '/foo%20bar/baz');
    }
}
