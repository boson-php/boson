<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Authority\AuthorityPrinterInterface;
use Boson\Component\Uri\Component\Authority\Rfc3986AuthorityPrinter;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Path\PathPrinterInterface;
use Boson\Component\Uri\Component\Path\Rfc3986PathPrinter;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Query\FormUrlEncodedQueryPrinter;
use Boson\Component\Uri\Component\Query\QueryPrinterInterface;
use Boson\Component\Uri\Component\Query\Rfc3986QueryPrinter;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Component\UserInfo\Rfc3986UserInfoPrinter;
use Boson\Component\Uri\Component\UserInfo\UserInfoPrinterInterface;
use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Component\Uri\Rfc3986UriPrinter;
use Boson\Component\Uri\Tests\Stub\QueryStub;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\UriPrinterInterface;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\UserInfoInterface;
use Boson\Contracts\Uri\UriInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class PrinterTest
{
    private static function repeated(): Query
    {
        return new Query((static function (): \Generator {
            yield 'a' => '1';
            yield 'b' => '2';
            yield 'a' => '3';
        })());
    }

    /**
     * Prints the segments delimited by the " > ".
     */
    private static function pathPrinter(): PathPrinterInterface
    {
        return new class implements PathPrinterInterface {
            public function print(PathInterface $path): string
            {
                return \implode(' > ', \iterator_to_array($path, false));
            }
        };
    }

    /**
     * Prints the names of the parameters only.
     */
    private static function queryPrinter(): QueryPrinterInterface
    {
        return new class implements QueryPrinterInterface {
            public function print(QueryInterface $query): string
            {
                return \implode(',', \array_keys($query->toArray()));
            }
        };
    }

    /**
     * Prints the path of the URI only.
     */
    private static function uriPrinter(): UriPrinterInterface
    {
        return new class implements UriPrinterInterface {
            public function print(UriInterface $uri): string
            {
                return 'custom:' . $uri->path->toString();
            }
        };
    }

    public function testRfc3986PathPrinter(): void
    {
        $path = new Path(['a b', 'c/d', 'x:y@z+!$&\'()*,;='], true);

        Assert::same(new Rfc3986PathPrinter()->print($path), '/a%20b/c%2Fd/x:y@z+!$&\'()*,;=');
        Assert::same($path->toString(), '/a%20b/c%2Fd/x:y@z+!$&\'()*,;=');
    }

    public function testPathWithPrinter(): void
    {
        $path = new Path(['a', 'b'], true);
        $copy = $path->withPrinter(self::pathPrinter());

        Assert::same($path->toString(), '/a/b');
        Assert::same($copy->toString(), 'a > b');
        Assert::same($copy->relative, 'a > b');
        Assert::true($copy->equals($path));
    }

    public function testFormUrlEncodedQueryPrinter(): void
    {
        $query = new Query(['q' => 'a+b c&~*-._', 'debug' => null, 'tags' => ['x', 'y']]);

        Assert::same(new FormUrlEncodedQueryPrinter()->print($query), 'q=a%2Bb+c%26%7E*-._&debug&tags=x&tags=y');
        Assert::same($query->toString(), 'q=a%2Bb+c%26%7E*-._&debug&tags=x&tags=y');
        Assert::same(new FormUrlEncodedQueryPrinter()->print(self::repeated()), 'a=1&b=2&a=3');
    }

    public function testRfc3986QueryPrinter(): void
    {
        $query = new Query(['q' => 'a+b c&d=e', 'debug' => null, 'tags' => ['x', null]], new Rfc3986QueryPrinter());

        Assert::same($query->toString(), 'q=a+b%20c%26d%3De&debug&tags=x&tags');
        Assert::same(new Rfc3986QueryPrinter()->print(self::repeated()), 'a=1&b=2&a=3');
    }

    public function testQueryPrinterPrintsListOfAnotherImplementation(): void
    {
        $query = new QueryStub([['tags', ['x', null]], ['a', '1']]);

        Assert::same(new FormUrlEncodedQueryPrinter()->print($query), 'tags=x&tags&a=1');
        Assert::same(new Rfc3986QueryPrinter()->print($query), 'tags=x&tags&a=1');
    }

    #[DataSet([new FormUrlEncodedQueryPrinter(), ['u', ['name' => 'x']]], 'form: nested map')]
    #[DataSet([new FormUrlEncodedQueryPrinter(), ['tags', [5 => 'x']]], 'form: list with keys')]
    #[DataSet([new Rfc3986QueryPrinter(), ['tags', [['x']]]], 'rfc 3986: nested list')]
    public function testQueryPrinterRejectsNotListValueOfAnotherImplementation(
        QueryPrinterInterface $printer,
        array $pair,
    ): never {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining('cannot be expressed');

        $printer->print(new QueryStub([$pair]));
    }

    public function testQueryWithPrinter(): void
    {
        $query = new Query(['q' => 'a b', 'page' => '2']);
        $copy = $query->withPrinter(self::queryPrinter());

        Assert::same($query->toString(), 'q=a+b&page=2');
        Assert::same($copy->toString(), 'q,page');
        Assert::true($copy->equals($query));
    }

    public function testDefaultUriPrinter(): void
    {
        $uri = new Uri(
            scheme: Scheme::Https,
            authority: new Authority('my host', 8080, new UserInfo('us:er', 'p@ss:w')),
            path: new Path(['a'], true),
            fragment: '/route?x=1',
        );

        Assert::same(new Rfc3986UriPrinter()->print($uri), 'https://us%3Aer:p%40ss:w@my%20host:8080/a#/route?x=1');
        Assert::same($uri->toString(), 'https://us%3Aer:p%40ss:w@my%20host:8080/a#/route?x=1');
    }

    #[DataSet(['[::1]', '[::1]'], 'ipv6')]
    #[DataSet(['[fe80::1%eth0]', '[fe80::1%25eth0]'], 'zone id')]
    #[DataSet(['[x]@evil.com]', '%5Bx%5D%40evil.com%5D'], 'not ip literal')]
    public function testRfc3986AuthorityPrinterHost(string $host, string $expected): void
    {
        Assert::same(new Rfc3986AuthorityPrinter()->print(new Authority($host)), $expected);
        Assert::same(new Authority($host)->toString(), $expected);
    }

    public function testRfc3986UserInfoPrinter(): void
    {
        $userInfo = new UserInfo('a:b@c', 'd:e@f');

        Assert::same(new Rfc3986UserInfoPrinter()->print($userInfo), 'a%3Ab%40c:d:e%40f');
        Assert::same($userInfo->toString(), 'a%3Ab%40c:d:e%40f');
    }

    public function testAuthorityWithPrinter(): void
    {
        $printer = new class implements AuthorityPrinterInterface {
            public function print(AuthorityInterface $authority): string
            {
                return \strtoupper($authority->host);
            }
        };

        $authority = new Authority('example.com', 8080);
        $copy = $authority->withPrinter($printer);

        Assert::same($authority->toString(), 'example.com:8080');
        Assert::same($copy->toString(), 'EXAMPLE.COM');
        Assert::same($copy->withPort(80)->toString(), 'EXAMPLE.COM');
        Assert::true($copy->equals($authority));
    }

    public function testUserInfoWithPrinter(): void
    {
        $printer = new class implements UserInfoPrinterInterface {
            public function print(UserInfoInterface $userInfo): string
            {
                return $userInfo->username . ':***';
            }
        };

        $userInfo = new UserInfo('user', 'secret');
        $copy = $userInfo->withPrinter($printer);

        Assert::same($copy->toString(), 'user:***');
        Assert::true($copy->equals($userInfo));
    }

    public function testUriPrinterUsesComponentPrinters(): void
    {
        $printer = new class implements UserInfoPrinterInterface {
            public function print(UserInfoInterface $userInfo): string
            {
                return $userInfo->username . ':***';
            }
        };

        $url = new Url(Scheme::Https, new Authority('example.com', userInfo: new UserInfo('user', 'secret', $printer)));

        Assert::same($url->toString(), 'https://user:***@example.com');
    }

    public function testUriWithPrinter(): void
    {
        $url = new Url(Scheme::Https, new Authority('example.com'), new Path(['a'], true));
        $copy = $url->withPrinter(self::uriPrinter());

        Assert::same($url->toString(), 'https://example.com/a');
        Assert::same($copy->toString(), 'custom:/a');
        Assert::true($copy->equals($url));
    }

    public function testCustomUriPrinterIsKeptByCopies(): void
    {
        $url = new Url(
            scheme: Scheme::Https,
            authority: new Authority('example.com'),
            path: new Path(['a'], true),
            printer: self::uriPrinter(),
        );

        Assert::same($url->toString(), 'custom:/a');
        Assert::same($url->withPath(new Path(['b'], true))->toString(), 'custom:/b');
        Assert::same($url->withFragment('x')->withScheme(Scheme::Http)->toString(), 'custom:/a');
    }

    public function testUriChecksPathSegmentsInsteadOfPrintedPath(): void
    {
        $printer = new class implements PathPrinterInterface {
            public function print(PathInterface $path): string
            {
                return '//' . \implode('/', \iterator_to_array($path, false));
            }
        };

        $uri = new Uri(path: new Path(['a'], printer: $printer));

        Assert::same($uri->path->toString(), '//a');
    }

    public function testPrintersSurviveSerialization(): void
    {
        $url = new Url(
            scheme: Scheme::Https,
            authority: new Authority('example.com'),
            path: new Path(['a b'], true),
            query: new Query(['q' => 'a b'], new Rfc3986QueryPrinter()),
        );

        $copy = \unserialize(\serialize($url));

        Assert::instanceOf($copy, Url::class);
        Assert::same($copy->toString(), 'https://example.com/a%20b?q=a%20b');
    }
}
