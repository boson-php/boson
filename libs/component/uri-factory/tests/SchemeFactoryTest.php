<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Factory\Component\UriSchemeFactory;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class SchemeFactoryTest
{
    private UriSchemeFactory $factory;

    #[BeforeTest]
    protected function createPathFactory(): void
    {
        $this->factory = new UriSchemeFactory();
    }

    public function testCreateSchemeFromStringWithStandardScheme(): void
    {
        $scheme = $this->factory->createSchemeFromString('HTTP');

        Assert::same($scheme->toString(), 'http');
    }

    public function testCreateSchemeFromStringWithUserDefinedScheme(): void
    {
        $scheme = $this->factory->createSchemeFromString('custom-scheme');

        Assert::instanceOf($scheme, Scheme::class);
        Assert::same($scheme->toString(), 'custom-scheme');
    }
}
