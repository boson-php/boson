<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Exception\IncompatibleUriComponentsException;
use Boson\Component\Uri\Uri;
use Boson\Component\Uri\Url;
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class UriTest
{
    public function testDefaultConstructor(): void
    {
        $uri = new Uri();

        Assert::true($uri->path->isEmpty);
        Assert::null($uri->query);
        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::null($uri->fragment);
        Assert::same($uri->toString(), '');
    }

    public function testConstructorWithPathOnly(): void
    {
        $path = new Path(['api', 'users'], true);
        $uri = new Uri(path: $path);

        Assert::same($uri->path, $path);
        Assert::null($uri->query);
        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::null($uri->fragment);
        Assert::null($uri->username);
        Assert::null($uri->password);
        Assert::null($uri->host);
        Assert::null($uri->port);
        Assert::same($uri->toString(), '/api/users');
        Assert::same((string) $uri, '/api/users');
    }

    public function testConstructorWithAllComponents(): void
    {
        $path = new Path(['api', 'users'], true);
        $query = new Query(['page' => '1']);
        $scheme = Scheme::from('https');
        $authority = new Authority('example.com', 8080, new UserInfo('username', 'password'));

        $uri = new Uri(
            scheme: $scheme,
            authority: $authority,
            path: $path,
            query: $query,
            fragment: 'section1',
        );

        Assert::same($uri->path, $path);
        Assert::same($uri->query, $query);
        Assert::same($uri->scheme, $scheme);
        Assert::same($uri->authority, $authority);
        Assert::same($uri->fragment, 'section1');
        Assert::same($uri->username, 'username');
        Assert::same($uri->password, 'password');
        Assert::same($uri->host, 'example.com');
        Assert::same($uri->port, 8080);
        Assert::same($uri->toString(), 'https://username:password@example.com:8080/api/users?page=1#section1');
        Assert::same((string) $uri, 'https://username:password@example.com:8080/api/users?page=1#section1');
    }

    public function testAuthorityShortcutsWithoutUserInfo(): void
    {
        $uri = new Uri(authority: new Authority('example.com', 8080));

        Assert::null($uri->username);
        Assert::null($uri->password);
        Assert::same($uri->host, 'example.com');
        Assert::same($uri->port, 8080);
    }

    public function testToStringWithScheme(): void
    {
        $uri = new Uri(scheme: Scheme::Https, path: new Path(['api', 'users'], true));

        Assert::same($uri->toString(), 'https:/api/users');
    }

    public function testToStringWithRootlessPathAndScheme(): void
    {
        $uri = new Uri(scheme: Scheme::Data, path: new Path(['text', 'plain;charset=utf-8']));

        Assert::same($uri->toString(), 'data:text/plain;charset=utf-8');
    }

    public function testToStringWithAuthority(): void
    {
        $uri = new Uri(authority: new Authority('example.com', 8080), path: new Path(['api', 'users'], true));

        Assert::same($uri->toString(), '//example.com:8080/api/users');
    }

    public function testToStringWithAuthorityAndEmptyPath(): void
    {
        $uri = new Uri(scheme: Scheme::Https, authority: new Authority('example.com'));

        Assert::same($uri->toString(), 'https://example.com');
    }

    public function testAuthorityWithRootlessPathThrows(): never
    {
        Expect::exception(IncompatibleUriComponentsException::class);

        new Uri(authority: new Authority('example.com'), path: new Path(['api']));
    }

    public function testNoAuthorityWithPathStartingWithDoubleSlashThrows(): never
    {
        Expect::exception(IncompatibleUriComponentsException::class);

        new Uri(path: new Path(['', 'example.com'], true));
    }

    public function testToStringWithRootPathAndAuthority(): void
    {
        $uri = new Uri(authority: new Authority('example.com', 80), path: new Path([''], true));

        Assert::same($uri->toString(), '//example.com:80/');
    }

    public function testToStringWithEmptyHost(): void
    {
        $uri = new Uri(
            scheme: Scheme::File,
            authority: new Authority(),
            path: new Path(['etc', 'hosts'], true),
        );

        Assert::same($uri->toString(), 'file:///etc/hosts');
    }

    public function testToStringWithQuery(): void
    {
        $uri = new Uri(path: new Path(['api', 'users'], true), query: new Query(['page' => '1', 'limit' => '10']));

        Assert::same($uri->toString(), '/api/users?page=1&limit=10');
    }

    public function testNullQueryIsOmitted(): void
    {
        $uri = new Uri(path: new Path(['api'], true), query: null);

        Assert::null($uri->query);
        Assert::same($uri->toString(), '/api');
    }

    public function testEmptyQueryRendersQuestionMark(): void
    {
        $uri = new Uri(path: new Path(['api'], true), query: new Query());

        Assert::same($uri->toString(), '/api?');
    }

    public function testEmptyFragmentRendersHash(): void
    {
        $uri = new Uri(path: new Path(['api'], true), fragment: '');

        Assert::same($uri->fragment, '');
        Assert::same($uri->toString(), '/api#');
    }

    #[DataSet(['section1', 'section1'], 'plain')]
    #[DataSet(['section with spaces', 'section%20with%20spaces'], 'spaces')]
    #[DataSet(['section/with/slashes?and=query#hash', 'section/with/slashes?and=query%23hash'], 'special chars')]
    #[DataSet(['/users/42?tab=1', '/users/42?tab=1'], 'frontend route')]
    #[DataSet(["a:b@c!$&'()*+,;=d", "a:b@c!$&'()*+,;=d"], 'sub-delims')]
    #[DataSet(['100%2F', '100%252F'], 'percent sign')]
    #[DataSet(['a[b]', 'a%5Bb%5D'], 'brackets')]
    #[DataSet(['секция', '%D1%81%D0%B5%D0%BA%D1%86%D0%B8%D1%8F'], 'unicode')]
    #[DataSet(['section😀emoji', 'section%F0%9F%98%80emoji'], 'emoji')]
    #[DataSet(["a\x00\x01b", 'a%00%01b'], 'control chars')]
    public function testFragmentIsDecodedAndStringIsEncoded(string $fragment, string $expected): void
    {
        $uri = new Uri(path: new Path(['api'], true), fragment: $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::same($uri->toString(), '/api#' . $expected);
    }

    public function testEqualsWithSameInstance(): void
    {
        $uri = new Uri(path: new Path(['api', 'users'], true));

        Assert::true($uri->equals($uri));
    }

    public function testEqualsWithIdenticalUri(): void
    {
        $uri1 = new Uri(
            scheme: Scheme::from('https'),
            authority: new Authority('example.com', 443),
            path: new Path(['api', 'users'], true),
            query: new Query(['page' => '1']),
            fragment: 'section1',
        );
        $uri2 = new Uri(
            scheme: Scheme::from('https'),
            authority: new Authority('example.com', 443),
            path: new Path(['api', 'users'], true),
            query: new Query(['page' => '1']),
            fragment: 'section1',
        );

        Assert::true($uri1->equals($uri2));
        Assert::true($uri2->equals($uri1));
    }

    public static function differentUris(): iterable
    {
        $path = new Path(['api', 'users'], true);

        yield 'different path' => [new Uri(path: new Path(['api', 'posts'], true))];
        yield 'different path absoluteness' => [new Uri(path: new Path(['api', 'users']))];
        yield 'query vs null query' => [new Uri(path: $path, query: new Query(['page' => '2']))];
        yield 'empty query vs null query' => [new Uri(path: $path, query: new Query())];
        yield 'scheme vs no scheme' => [new Uri(scheme: Scheme::Http, path: $path)];
        yield 'authority vs no authority' => [new Uri(authority: new Authority('example.com'), path: $path)];
        yield 'fragment vs no fragment' => [new Uri(path: $path, fragment: 'section1')];
        yield 'empty fragment vs no fragment' => [new Uri(path: $path, fragment: '')];
    }

    #[DataProvider('differentUris')]
    public function testNotEquals(Uri $other): void
    {
        $uri = new Uri(path: new Path(['api', 'users'], true));

        Assert::false($uri->equals($other));
        Assert::false($other->equals($uri));
    }

    public function testEqualsWithDifferentComponentValues(): void
    {
        $path = new Path(['api'], true);

        Assert::false(new Uri(scheme: Scheme::Http, path: $path)
            ->equals(new Uri(scheme: Scheme::Https, path: $path)));
        Assert::false(new Uri(path: $path, query: new Query(['page' => '1']))
            ->equals(new Uri(path: $path, query: new Query(['page' => '2']))));
        Assert::false(new Uri(authority: new Authority('example.com'), path: $path)
            ->equals(new Uri(authority: new Authority('example.org'), path: $path)));
        Assert::false(new Uri(path: $path, fragment: 'a')
            ->equals(new Uri(path: $path, fragment: 'b')));
    }

    public function testEqualsWithNonUri(): void
    {
        $uri = new Uri(path: new Path(['api', 'users'], true));

        Assert::false($uri->equals('/api/users'));
        Assert::false($uri->equals(null));
    }

    public function testImplementsUriInterface(): void
    {
        Assert::instanceOf(new Uri(), UriInterface::class);
    }

    public function testUrlImplementsUrlInterface(): void
    {
        $scheme = Scheme::from('https');
        $url = new Url(
            scheme: $scheme,
            authority: new Authority('example.com'),
            path: new Path(['api'], true),
            query: new Query(['a' => 'b']),
            fragment: 'top',
        );

        Assert::instanceOf($url, UrlInterface::class);
        Assert::same($url->scheme, $scheme);
        Assert::same($url->toString(), 'https://example.com/api?a=b#top');
    }

    public function testUrlWithSchemeOnly(): void
    {
        $url = new Url(Scheme::Data, path: new Path(['text', 'plain']));

        Assert::null($url->authority);
        Assert::null($url->query);
        Assert::null($url->fragment);
        Assert::same($url->toString(), 'data:text/plain');
    }

    public function testUrlEqualsUriWithSameComponents(): void
    {
        $url = new Url(Scheme::from('https'), new Authority('example.com'), new Path(['api'], true));
        $uri = new Uri(Scheme::from('https'), new Authority('example.com'), new Path(['api'], true));

        Assert::true($url->equals($uri));
        Assert::true($uri->equals($url));
    }

    public function testComplexUriExample(): void
    {
        $uri = new Uri(
            scheme: Scheme::from('https'),
            authority: new Authority('api.example.com', 443, new UserInfo('admin', 'secret123')),
            path: new Path(['api', 'v1', 'users', '123'], true),
            query: new Query(['include' => ['profile', 'posts'], 'page' => '1', 'limit' => '10']),
            fragment: 'user-details',
        );

        $expected = 'https://admin:secret123@api.example.com:443/api/v1/users/123'
            . '?include=profile&include=posts&page=1&limit=10#user-details';

        Assert::same($uri->toString(), $expected);
        Assert::same((string) $uri, $expected);
    }

    public function testWithMethodsReturnChangedCopy(): void
    {
        $uri = new Uri(path: new Path(['a'], true));

        $copy = $uri->withQuery(new Query(['b' => '1']))->withFragment('c');

        Assert::same($uri->toString(), '/a');
        Assert::same($copy->toString(), '/a?b=1#c');
    }

    public function testUrlWithMethodsReturnUrl(): void
    {
        $url = new Url(Scheme::Https, new Authority('example.com'));

        Assert::instanceOf($url->withPath(new Path(['a'], true)), Url::class);
        Assert::same($url->withScheme(Scheme::Http)->toString(), 'http://example.com');
    }

    public function testWithAuthorityChecksPath(): never
    {
        $uri = new Uri(path: new Path(['', 'evil.com'], true), authority: new Authority('example.com'));

        Expect::exception(IncompatibleUriComponentsException::class);

        $uri->withAuthority(null);
    }

    public function testJsonSerializeReturnsString(): void
    {
        $url = new Url(Scheme::Https, new Authority('example.com'), new Path(['a'], true));

        Assert::same(\json_encode(['url' => $url]), '{"url":"https:\/\/example.com\/a"}');
        Assert::same(\json_encode(new Uri(path: new Path(['a'], true))), '"\/a"');
    }

    #[DataSet([['a:b'], 'a%3Ab'], 'first segment')]
    #[DataSet([['a:b', 'c:d'], 'a%3Ab/c:d'], 'only first segment')]
    #[DataSet([['a', 'c:d'], 'a/c:d'], 'second segment')]
    public function testColonInFirstSegmentOfRelativeReferenceIsEncoded(array $segments, string $expected): void
    {
        Assert::same(new Uri(path: new Path($segments))->toString(), $expected);
    }

    public function testColonInPathOfUriWithSchemeIsKept(): void
    {
        Assert::same(new Url(new Scheme('urn'), path: new Path(['isbn:0451450523']))->toString(), 'urn:isbn:0451450523');
        Assert::same(new Uri(path: new Path(['a:b'], true))->toString(), '/a:b');
    }
}
