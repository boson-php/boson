<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Query\FormUrlEncodedQueryPrinter;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Exception\IncompatibleUriComponentsException;
use Boson\Component\Uri\Factory\Component\Query\Rfc3986QueryFactory;
use Boson\Component\Uri\Factory\Exception\InvalidUriException;
use Boson\Component\Uri\Factory\WhatWgUrlFactory;
use Boson\Component\Uri\Url;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class WhatWgUrlFactoryTest
{
    #[DataSet(['https://example.com/path', 'https://example.com/path'], 'url')]
    #[DataSet(['https://example.com', 'https://example.com/'], 'special url has root path')]
    #[DataSet(['file:///etc/hosts', 'file:///etc/hosts'], 'empty host')]
    #[DataSet(['about:blank', 'about:blank'], 'opaque path')]
    #[DataSet(['mailto:user@example.com', 'mailto:user@example.com'], 'no authority')]
    #[DataSet(['blob:https://example.com/uuid', 'blob:https://example.com/uuid'], 'url in path')]
    #[DataSet(['HTTPS://EXAMPLE.com', 'https://example.com/'], 'lowercase')]
    #[DataSet(['https://example.com:443/', 'https://example.com/'], 'default port')]
    #[DataSet(['https://example.com:8443/', 'https://example.com:8443/'], 'custom port')]
    #[DataSet(['https://example.com/a/../b/./c', 'https://example.com/b/c'], 'dot segments')]
    #[DataSet(['http://example.com\\a\\b', 'http://example.com/a/b'], 'backslash')]
    #[DataSet(['https://пример.рф/', 'https://xn--e1afmkfd.xn--p1ai/'], 'idna')]
    #[DataSet(['https://example.com/?', 'https://example.com/?'], 'empty query')]
    #[DataSet(['https://example.com/?x', 'https://example.com/?x'], 'parameter without value')]
    #[DataSet(['https://example.com/?q=a+b%2Bc&a=1&b=2&a=3', 'https://example.com/?q=a+b%2Bc&a=1&b=2&a=3'], 'query is kept')]
    #[DataSet(['https://example.com/?q=a%20b', 'https://example.com/?q=a+b'], 'space is printed as plus')]
    #[DataSet(['https://example.com/#', 'https://example.com/#'], 'empty fragment')]
    #[DataSet(['https://example.com/#/route?x=1', 'https://example.com/#/route?x=1'], 'frontend route')]
    #[DataSet(['https://[::1]:8080/', 'https://[::1]:8080/'], 'ip literal')]
    public function testUrlIsParsedLikeBrowser(string $url, string $expected): void
    {
        Assert::same(new WhatWgUrlFactory()->createUrlFromString($url)->toString(), $expected);
    }

    public function testComponentsAreDecoded(): void
    {
        $url = new WhatWgUrlFactory()->createUrlFromString(
            'https://us%20er:p%40ss@example.com:8080/a%2Fb/c d?q=a+b&debug&tags[]=x#f g',
        );

        Assert::same($url->scheme, Scheme::Https);
        Assert::same($url->username, 'us er');
        Assert::same($url->password, 'p@ss');
        Assert::same($url->host, 'example.com');
        Assert::same($url->port, 8080);
        Assert::same(\iterator_to_array($url->path), ['a/b', 'c d']);
        Assert::same($url->query?->toArray(), ['q' => 'a b', 'debug' => null, 'tags[]' => 'x']);
        Assert::same($url->fragment, 'f g');
    }

    #[DataSet(['../c?x', 'https://example.com/a/b', 'https://example.com/c?x'], 'relative path')]
    #[DataSet(['/c', 'https://example.com/a/b', 'https://example.com/c'], 'absolute path')]
    #[DataSet(['//other.com/c', 'https://example.com/a/b', 'https://other.com/c'], 'network path')]
    #[DataSet(['#top', 'https://example.com/a?b', 'https://example.com/a?b#top'], 'fragment')]
    #[DataSet(['about:blank', 'https://example.com', 'about:blank'], 'base is ignored')]
    public function testRelativeReferenceIsResolved(string $url, string $base, string $expected): void
    {
        Assert::same(new WhatWgUrlFactory()->createUrlFromString($url, $base)->toString(), $expected);
    }

    public function testStringableIsAccepted(): void
    {
        $base = new Url(Scheme::Https, new Authority('example.com'), new Path(['a', 'b'], true));

        Assert::same(new WhatWgUrlFactory()->createUrlFromString('c', $base)->toString(), 'https://example.com/a/c');
    }

    public function testComponentFactoryIsUsed(): void
    {
        $url = new WhatWgUrlFactory(queries: new Rfc3986QueryFactory())
            ->createUrlFromString('https://example.com/?q=a+b');

        Assert::same($url->query?->get('q'), 'a+b');
        Assert::same($url->toString(), 'https://example.com/?q=a+b');
    }

    #[DataProvider('provideUrls')]
    public function testRoundTrip(Url $url): void
    {
        Assert::true(new WhatWgUrlFactory()->createUrlFromString($url)->equals($url));
    }

    /**
     * @return iterable<string, array{Url}>
     */
    public static function provideUrls(): iterable
    {
        yield 'full' => [new Url(
            scheme: Scheme::Https,
            authority: new Authority('example.com', 8080, new UserInfo('us:er', 'p@ss:w')),
            path: new Path(['a/b', 'c d', 'e+f', '', 'x:y@z'], true),
            query: new Query((static function (): \Generator {
                yield 'q' => 'a+b &=';
                yield 'debug' => null;
                yield 'tags' => 'x';
                yield 'tags' => 'y';
            })(), new FormUrlEncodedQueryPrinter()),
            fragment: '/route?x=1#y',
        )];
        yield 'opaque path' => [new Url(new Scheme('mailto'), path: new Path(['user@example.com']))];
        yield 'empty host' => [new Url(Scheme::File, new Authority(), new Path(['etc', 'hosts'], true))];
    }

    #[DataSet(['/relative', 'MissingSchemeNonRelativeUrl'], 'relative without base')]
    #[DataSet(['https://example.com:99999', 'PortOutOfRange'], 'port out of range')]
    #[DataSet(['https://exa mple.com', 'DomainInvalidCodePoint'], 'invalid host')]
    public function testInvalidUrlThrows(string $url, string $error): never
    {
        Expect::exception(InvalidUriException::class)
            ->withMessage(\sprintf('The URL is not valid (%s)', $error));

        new WhatWgUrlFactory()->createUrlFromString($url);
    }

    public function testBaseIsNotValidatedForAbsoluteUrl(): void
    {
        $url = new WhatWgUrlFactory()->createUrlFromString('https://example.com/a', '/not-absolute');

        Assert::same($url->toString(), 'https://example.com/a');
    }

    public function testInvalidBaseThrows(): never
    {
        Expect::exception(InvalidUriException::class)
            ->withMessage('The base URL is not a valid absolute URL (MissingSchemeNonRelativeUrl)');

        new WhatWgUrlFactory()->createUrlFromString('/path', '/not-absolute');
    }

    public function testPathLookingLikeAuthorityThrows(): void
    {
        try {
            new WhatWgUrlFactory()->createUrlFromString('foo:/.//bar');
        } catch (InvalidUriException $e) {
            Assert::instanceOf($e->getPrevious(), IncompatibleUriComponentsException::class);

            return;
        }

        Assert::fail('The exception is not thrown');
    }

    public function testMessageDoesNotContainCredentials(): void
    {
        try {
            new WhatWgUrlFactory()->createUrlFromString('https://user:secret@example.com:99999');
        } catch (InvalidUriException $e) {
            Assert::false(\str_contains($e->getMessage(), 'secret'));

            return;
        }

        Assert::fail('The exception is not thrown');
    }
}
