<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Factory\Component\UriQueryFactory;
use Testo\Assert;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class QueryFactoryTest
{
    private UriQueryFactory $factory;

    #[BeforeTest]
    protected function createPathFactory(): void
    {
        $this->factory = new UriQueryFactory();
    }

    public function testCreateQueryFromStringWithSimpleQuery(): void
    {
        $query = $this->factory->createQueryFromString('foo=bar&baz=qux');

        Assert::same($query->toString(), 'foo=bar&baz=qux');
    }

    public function testCreateQueryFromStringWithEmptyQuery(): void
    {
        $query = $this->factory->createQueryFromString('');

        Assert::same($query->toString(), '');
    }

    public function testCreateQueryFromStringWithArrayParameter(): void
    {
        $query = $this->factory->createQueryFromString('tags[]=php&tags[]=test');

        Assert::same($query->toString(), 'tags%5B0%5D=php&tags%5B1%5D=test');
    }
}
