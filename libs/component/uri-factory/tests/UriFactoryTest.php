<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Factory\Component\UriPathFactory;
use Boson\Component\Uri\Factory\Component\UriQueryFactory;
use Boson\Component\Uri\Factory\Component\UriSchemeFactory;
use Boson\Component\Uri\Factory\Exception\InvalidUriException;
use Boson\Component\Uri\Factory\Exception\InvalidUriSchemeComponentException;
use Boson\Component\Uri\Factory\UriFactory;
use Boson\Component\Uri\Uri;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\Factory\Component\UriSchemeFactoryInterface;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class UriFactoryTest
{
    private UriFactory $factory;

    #[BeforeTest]
    protected function createPathFactory(): void
    {
        $this->factory = new UriFactory();
    }

    public function testCreateUriFromStringWithFullUri(): void
    {
        $uri = $this->factory->createUriFromString('https://user:pass@host:8080/path/to/resource?foo=bar#frag');

        Assert::same($uri->scheme?->toString(), 'https');
        Assert::same($uri->authority?->host, 'host');
        Assert::same($uri->authority?->port, 8080);
        Assert::same($uri->authority?->userInfo?->user, 'user');
        Assert::same($uri->authority?->userInfo?->password, 'pass');
        Assert::same($uri->path->toString(), '/path/to/resource');
        Assert::same($uri->query->toString(), 'foo=bar');
        Assert::same($uri->fragment, 'frag');
    }

    public function testCreateUriFromStringWithMinimalUri(): void
    {
        $uri = $this->factory->createUriFromString('/');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '/');
        Assert::same($uri->query->toString(), '');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithInvalidUri(): void
    {
        $uri = $this->factory->createUriFromString('!@#$%^&*()');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '%21%40');
        Assert::same($uri->query->toString(), '');
        Assert::same($uri->fragment, '$%^&*()');
    }

    public function testCreateUriFromStringWithEmptyScheme(): void
    {
        $uri = $this->factory->createUriFromString('://example.com/path');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '%3A/example.com/path');
        Assert::same($uri->query->toString(), '');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithEmptySchemeStringThrowsException(): void
    {
        $schemeFactory = new UriSchemeFactory();

        Expect::exception(InvalidUriSchemeComponentException::class)->withMessageContaining('URI scheme cannot be empty');

        $schemeFactory->createSchemeFromString('');
    }

    public function testCreateUriFromStringWithStringableObjectThrowingException(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                throw new \RuntimeException('String casting failed');
            }
        };

        Expect::exception(InvalidUriException::class)->withMessageContaining('An error occurred while converting an URI of type');

        $this->factory->createUriFromString($stringable);
    }

    public function testCreateUriFromStringWithEmptyString(): void
    {
        $uri = $this->factory->createUriFromString('');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '');
        Assert::same($uri->query->toString(), '');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithOnlyFragment(): void
    {
        $uri = $this->factory->createUriFromString('#fragment');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '');
        Assert::same($uri->query->toString(), '');
        Assert::same($uri->fragment, 'fragment');
    }

    public function testCreateUriFromStringWithOnlyQuery(): void
    {
        $uri = $this->factory->createUriFromString('?key=value');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '');
        Assert::same($uri->query->toString(), 'key=value');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithMalformedAuthority(): void
    {
        $uri = $this->factory->createUriFromString('http://user@:8080/path');

        // parse_url returns false for malformed authority, so all components are reset to defaults
        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '');
        Assert::same($uri->query->toString(), '');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithInvalidPort(): void
    {
        $uri = $this->factory->createUriFromString('http://example.com:99999/path');

        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->path->toString(), '');
        Assert::same($uri->query->toString(), '');
        Assert::null($uri->fragment);
    }

    public function testCreateUriFromStringWithUriInterfaceReturnsClone(): void
    {
        $pathFactory = new UriPathFactory();
        $queryFactory = new UriQueryFactory();
        $schemeFactory = new UriSchemeFactory();

        $originalUri = new Uri(
            path: $pathFactory->createPathFromString('/test/path'), query: $queryFactory->createQueryFromString(
                'param=value',
            ), scheme: $schemeFactory->createSchemeFromString('https'), authority: null, fragment: 'test-fragment',
        );

        $clonedUri = $this->factory->createUriFromString($originalUri);

        Assert::notSame($clonedUri, $originalUri);
        Assert::same($clonedUri->path->toString(), '/test/path');
        Assert::same($clonedUri->query->toString(), 'param=value');
        Assert::same($clonedUri->scheme?->toString(), 'https');
        Assert::same($clonedUri->fragment, 'test-fragment');
    }

    public function testCreateUriFromStringWithStringableObject(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                return 'https://example.com/path?param=value#fragment';
            }
        };

        $uri = $this->factory->createUriFromString($stringable);

        Assert::same($uri->scheme?->toString(), 'https');
        Assert::same($uri->authority?->host, 'example.com');
        Assert::same($uri->path->toString(), '/path');
        Assert::same($uri->query->toString(), 'param=value');
        Assert::same($uri->fragment, 'fragment');
    }

    public function testCreateUriFromStringWithComponentExceptionIsWrapped(): void
    {
        $schemeFactory = new class implements UriSchemeFactoryInterface {
            public function createSchemeFromString(\Stringable|string $scheme): SchemeInterface
            {
                throw new InvalidUriSchemeComponentException('Test exception');
            }
        };

        $factory = new UriFactory(schemes: $schemeFactory);

        Expect::exception(InvalidUriException::class)->withMessageContaining('Test exception');

        $factory->createUriFromString('https://example.com');
    }
}
