<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Query\Rfc3986QueryPrinter;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Exception\InvalidAuthorityException;
use Boson\Component\Uri\Factory\Component\Query\FormUrlEncodedQueryFactory;
use Boson\Component\Uri\Factory\Exception\InvalidUriException;
use Boson\Component\Uri\Factory\Rfc3986UriFactory;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\UserInfoInterface;
use Boson\Contracts\Uri\UriInterface;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class Rfc3986UriFactoryTest
{
    #[DataSet(['https://example.com/path'], 'url')]
    #[DataSet(['file:///etc/hosts'], 'empty host')]
    #[DataSet(['mailto:user@example.com'], 'no authority')]
    #[DataSet(['urn:isbn:0451450523'], 'colon in path')]
    #[DataSet(['//example.com/path'], 'network-path reference')]
    #[DataSet(['/path?key=value#top'], 'absolute-path reference')]
    #[DataSet(['../path'], 'relative-path reference')]
    #[DataSet(['/path?'], 'empty query')]
    #[DataSet(['/path?debug&a=1&b=2&a=3'], 'parameter without value and repeated name')]
    #[DataSet(['#'], 'empty fragment')]
    #[DataSet([''], 'empty reference')]
    #[DataSet(['http://EXAMPLE.com:80/a/../b'], 'not normalized')]
    #[DataSet(['https://[::1]:8080/'], 'ip literal')]
    #[DataSet(['https://user:p%40ss@example.com/a%2Fb/c+d?q=a+b%20c#/route?x=1'], 'encoded')]
    public function testUriStringIsKept(string $uri): void
    {
        Assert::same(new Rfc3986UriFactory()->createUriFromString($uri)->toString(), $uri);
    }

    public function testComponentsAreDecoded(): void
    {
        $uri = new Rfc3986UriFactory()->createUriFromString(
            'https://us%20er:p%40ss@exa%6Dple.com:8080/a%2Fb/c+d?q=a+b%20c&debug&page=#f%20g',
        );

        Assert::same($uri->scheme, Scheme::Https);
        Assert::same($uri->username, 'us er');
        Assert::same($uri->password, 'p@ss');
        Assert::same($uri->host, 'example.com');
        Assert::same($uri->port, 8080);
        Assert::same(\iterator_to_array($uri->path), ['a/b', 'c+d']);
        Assert::same($uri->query?->toArray(), ['q' => 'a+b c', 'debug' => null, 'page' => '']);
        Assert::same($uri->fragment, 'f g');
    }

    public function testUndefinedAndEmptyComponentsAreDistinguished(): void
    {
        $factory = new Rfc3986UriFactory();

        Assert::null($factory->createUriFromString('/path')->query);
        Assert::same(\count($factory->createUriFromString('/path?')->query ?? []), 0);
        Assert::null($factory->createUriFromString('/path')->fragment);
        Assert::same($factory->createUriFromString('/path#')->fragment, '');
        Assert::null($factory->createUriFromString('mailto:a@b.c')->authority);
        Assert::same($factory->createUriFromString('file:///etc/hosts')->host, '');
    }

    #[DataSet(['http://@example.com', 'http://example.com'], 'empty user info')]
    #[DataSet(['http://user:@example.com', 'http://user@example.com'], 'empty password')]
    #[DataSet(['http://:pass@example.com', 'http://:pass@example.com'], 'empty username')]
    public function testEmptyCredentialsAreOmitted(string $uri, string $expected): void
    {
        Assert::same(new Rfc3986UriFactory()->createUriFromString($uri)->toString(), $expected);
    }

    public function testBuiltInSchemeIsReturnedAsConstant(): void
    {
        Assert::same(new Rfc3986UriFactory()->createUriFromString('HTTPS://example.com')->scheme, Scheme::Https);
    }

    public function testStringableIsAccepted(): void
    {
        $uri = new Rfc3986UriFactory()->createUriFromString(new Uri(path: new Path(['a'], true)));

        Assert::same($uri->toString(), '/a');
    }

    public function testComponentFactoriesAndPrinterAreUsed(): void
    {
        $printer = new class implements UriPrinterInterface {
            public function print(UriInterface $uri): string
            {
                return 'custom:' . $uri->path . '?' . $uri->query;
            }
        };

        $factory = new Rfc3986UriFactory(
            queries: new FormUrlEncodedQueryFactory(),
            printer: $printer,
        );

        $uri = $factory->createUriFromString('https://example.com/a?q=a+b');

        Assert::same($uri->query?->get('q'), 'a b');
        Assert::same($uri->toString(), 'custom:/a?q=a+b');
    }

    public function testAuthorityAndUserInfoPrintersAreUsed(): void
    {
        $factory = new Rfc3986UriFactory(
            authorityPrinter: new class implements AuthorityPrinterInterface {
                public function print(AuthorityInterface $authority): string
                {
                    return $authority->userInfo . '@' . \strtoupper($authority->host);
                }
            },
            userInfoPrinter: new class implements UserInfoPrinterInterface {
                public function print(UserInfoInterface $userInfo): string
                {
                    return $userInfo->username . ':***';
                }
            },
        );

        $uri = $factory->createUriFromString('https://user:secret@example.com/a');

        Assert::same($uri->toString(), 'https://user:***@EXAMPLE.COM/a');
        Assert::same($uri->password, 'secret');
    }

    #[DataProvider('provideUris')]
    public function testUriRoundTrip(Uri $uri): void
    {
        Assert::true(new Rfc3986UriFactory()->createUriFromString($uri)->equals($uri));
    }

    /**
     * @return iterable<string, array{Uri}>
     */
    public static function provideUris(): iterable
    {
        yield 'full' => [new Uri(
            scheme: Scheme::Https,
            authority: new Authority('my host', 8080, new UserInfo('us:er', 'p@ss:w')),
            path: new Path(['a/b', 'c d', 'e+f', '', 'x:y@z'], true),
            query: new Query((static function (): \Generator {
                yield 'q' => 'a+b &=';
                yield 'debug' => null;
                yield 'tags' => 'x';
                yield 'tags' => 'y';
            })(), new Rfc3986QueryPrinter()),
            fragment: '/route?x=1#y',
        )];
        yield 'relative with colon' => [new Uri(path: new Path(['a:b', 'c:d']))];
        yield 'custom scheme' => [new Uri(new Scheme('git+ssh'), new Authority('host'), new Path(['repo'], true))];
        yield 'ip literal' => [new Uri(Scheme::Http, new Authority('[::1]', 80))];
        yield 'unicode' => [new Uri(
            scheme: Scheme::Http,
            authority: new Authority('пример.рф'),
            path: new Path(['путь'], true),
            query: new Query(['к' => 'в']),
            fragment: 'фрагмент',
        )];
    }

    #[DataSet(['/a b'], 'space')]
    #[DataSet(['/a?tags[]=x'], 'raw brackets in query')]
    #[DataSet(['http://exa mple.com'], 'space in host')]
    #[DataSet(['%zz'], 'invalid percent-encoding')]
    public function testInvalidUriThrows(string $uri): never
    {
        Expect::exception(InvalidUriException::class)
            ->withMessage('The URI is not a valid URI reference');

        new Rfc3986UriFactory()->createUriFromString($uri);
    }

    public function testUnsupportedComponentsThrow(): void
    {
        try {
            new Rfc3986UriFactory()->createUriFromString('http://example.com:99999');
        } catch (InvalidUriException $e) {
            Assert::same($e->getMessage(), 'The URI components are not supported by the implementation');
            Assert::instanceOf($e->getPrevious(), InvalidAuthorityException::class);

            return;
        }

        Assert::fail('The exception is not thrown');
    }

    #[DataSet(['https://example.com/path', null, 'https://example.com/path'], 'absolute')]
    #[DataSet(['../c?x', 'https://example.com/a/b', 'https://example.com/c?x'], 'relative path')]
    #[DataSet(['//other.com/c', 'https://example.com/a/b', 'https://other.com/c'], 'network path')]
    #[DataSet(['#top', 'https://example.com/a?b', 'https://example.com/a?b#top'], 'fragment')]
    #[DataSet(['about:blank', 'https://example.com', 'about:blank'], 'base is ignored')]
    public function testUrl(string $url, ?string $base, string $expected): void
    {
        $result = new Rfc3986UriFactory()->createUrlFromString($url, $base);

        Assert::instanceOf($result, Url::class);
        Assert::same($result->toString(), $expected);
    }

    public function testBaseIsNotValidatedForAbsoluteUrl(): void
    {
        $url = new Rfc3986UriFactory()->createUrlFromString('https://example.com/a', '/not-absolute');

        Assert::same($url->toString(), 'https://example.com/a');
    }

    public function testRelativeUrlWithoutBaseThrows(): never
    {
        Expect::exception(InvalidUriException::class)
            ->withMessageContaining('cannot be relative');

        new Rfc3986UriFactory()->createUrlFromString('/path');
    }

    #[DataSet(['/relative'], 'relative')]
    #[DataSet(['%zz'], 'invalid')]
    public function testInvalidBaseThrows(string $base): never
    {
        Expect::exception(InvalidUriException::class)
            ->withMessage('The base URL is not a valid absolute URL');

        new Rfc3986UriFactory()->createUrlFromString('c', $base);
    }

    public function testMessageDoesNotContainCredentials(): void
    {
        try {
            new Rfc3986UriFactory()->createUriFromString('http://user:secret@exa mple.com');
        } catch (InvalidUriException $e) {
            Assert::false(\str_contains($e->getMessage(), 'secret'));

            return;
        }

        Assert::fail('The exception is not thrown');
    }
}
