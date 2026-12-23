<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests;

use Boson\Component\Uri\Component\Authority;
use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\UserInfo;
use Boson\Component\Uri\Uri;
use Boson\Contracts\Uri\UriInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class UriTest
{
    public function testConstructorWithPathOnly(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::same($uri->path, $path);
        Assert::instanceOf($uri->query, Query::class);
        Assert::same($uri->query->count(), 0);
        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::null($uri->fragment);
        Assert::null($uri->user);
        Assert::null($uri->password);
        Assert::null($uri->host);
        Assert::null($uri->port);
    }

    public function testConstructorWithAllComponents(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query(['page' => '1']);
        $scheme = Scheme::from('https');
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', 8080, $userInfo);
        $fragment = 'section1';

        $uri = new Uri($path, $query, $scheme, $authority, $fragment);

        Assert::same($uri->path, $path);
        Assert::same($uri->query, $query);
        Assert::same($uri->scheme, $scheme);
        Assert::same($uri->authority, $authority);
        Assert::same($uri->fragment, $fragment);
        Assert::same($uri->user, 'username');
        Assert::same($uri->password, 'password');
        Assert::same($uri->host, 'example.com');
        Assert::same($uri->port, 8080);
    }

    public function testConstructorWithSchemeAndAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $scheme = Scheme::from('http');
        $authority = new Authority('example.com', 80);

        $uri = new Uri($path, new Query(), $scheme, $authority);

        Assert::same($uri->path, $path);
        Assert::same($uri->scheme, $scheme);
        Assert::same($uri->authority, $authority);
        Assert::null($uri->fragment);
        Assert::null($uri->user);
        Assert::null($uri->password);
        Assert::same($uri->host, 'example.com');
        Assert::same($uri->port, 80);
    }

    public function testConstructorWithFragmentOnly(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'section1';

        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->path, $path);
        Assert::null($uri->scheme);
        Assert::null($uri->authority);
        Assert::same($uri->fragment, $fragment);
        Assert::null($uri->user);
        Assert::null($uri->password);
        Assert::null($uri->host);
        Assert::null($uri->port);
    }

    public function testToStringWithPathOnly(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::same((string) $uri, '/api/users');
        Assert::same($uri->toString(), '/api/users');
    }

    public function testToStringWithScheme(): void
    {
        $path = new Path(['api', 'users']);
        $scheme = Scheme::from('https');
        $uri = new Uri($path, new Query(), $scheme);

        Assert::same((string) $uri, 'https:/api/users');
        Assert::same($uri->toString(), 'https:/api/users');
    }

    public function testToStringWithAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $authority = new Authority('example.com', 8080);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same((string) $uri, '//example.com:8080/api/users');
        Assert::same($uri->toString(), '//example.com:8080/api/users');
    }

    public function testToStringWithSchemeAndAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $scheme = Scheme::from('https');
        $authority = new Authority('example.com', 443);
        $uri = new Uri($path, new Query(), $scheme, $authority);

        Assert::same((string) $uri, 'https://example.com:443/api/users');
        Assert::same($uri->toString(), 'https://example.com:443/api/users');
    }

    public function testToStringWithQuery(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query(['page' => '1', 'limit' => '10']);
        $uri = new Uri($path, $query);

        Assert::same((string) $uri, '/api/users?page=1&limit=10');
        Assert::same($uri->toString(), '/api/users?page=1&limit=10');
    }

    public function testToStringWithFragment(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'section1';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same((string) $uri, '/api/users#section1');
        Assert::same($uri->toString(), '/api/users#section1');
    }

    public function testToStringWithAllComponents(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query(['page' => '1']);
        $scheme = Scheme::from('https');
        $userInfo = new UserInfo('username', 'password');
        $authority = new Authority('example.com', 8080, $userInfo);
        $fragment = 'section1';

        $uri = new Uri($path, $query, $scheme, $authority, $fragment);

        Assert::same((string) $uri, 'https://username:password@example.com:8080/api/users?page=1#section1');
        Assert::same($uri->toString(), 'https://username:password@example.com:8080/api/users?page=1#section1');
    }

    public function testToStringWithEmptyQuery(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query();
        $uri = new Uri($path, $query);

        Assert::same((string) $uri, '/api/users');
        Assert::same($uri->toString(), '/api/users');
    }

    public function testToStringWithEmptyPath(): void
    {
        $path = new Path();
        $uri = new Uri($path);

        Assert::same((string) $uri, '/');
        Assert::same($uri->toString(), '/');
    }

    public function testToStringWithEmptyPathAndAuthority(): void
    {
        $path = new Path();
        $authority = new Authority('example.com', 80);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same((string) $uri, '//example.com:80/');
        Assert::same($uri->toString(), '//example.com:80/');
    }

    public function testToStringWithFragmentContainingSpecialCharacters(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'section with spaces';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same((string) $uri, '/api/users#section%20with%20spaces');
        Assert::same($uri->toString(), '/api/users#section%20with%20spaces');
    }

    public function testToStringWithFragmentContainingUnicode(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'секция';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same((string) $uri, '/api/users#%D1%81%D0%B5%D0%BA%D1%86%D0%B8%D1%8F');
        Assert::same($uri->toString(), '/api/users#%D1%81%D0%B5%D0%BA%D1%86%D0%B8%D1%8F');
    }

    public function testEqualsWithSameInstance(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::true($uri->equals($uri));
    }

    public function testEqualsWithIdenticalUri(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query(['page' => '1']);
        $scheme = Scheme::from('https');
        $authority = new Authority('example.com', 443);
        $fragment = 'section1';

        $uri1 = new Uri($path, $query, $scheme, $authority, $fragment);
        $uri2 = new Uri($path, $query, $scheme, $authority, $fragment);

        Assert::true($uri1->equals($uri2));
        Assert::true($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentPath(): void
    {
        $path1 = new Path(['api', 'users']);
        $path2 = new Path(['api', 'posts']);
        $uri1 = new Uri($path1);
        $uri2 = new Uri($path2);

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentQuery(): void
    {
        $path = new Path(['api', 'users']);
        $query1 = new Query(['page' => '1']);
        $query2 = new Query(['page' => '2']);
        $uri1 = new Uri($path, $query1);
        $uri2 = new Uri($path, $query2);

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentScheme(): void
    {
        $path = new Path(['api', 'users']);
        $scheme1 = Scheme::from('http');
        $scheme2 = Scheme::from('https');
        $uri1 = new Uri($path, new Query(), $scheme1);
        $uri2 = new Uri($path, new Query(), $scheme2);

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $authority1 = new Authority('example.com', 80);
        $authority2 = new Authority('example.org', 80);
        $uri1 = new Uri($path, new Query(), null, $authority1);
        $uri2 = new Uri($path, new Query(), null, $authority2);

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentFragment(): void
    {
        $path = new Path(['api', 'users']);
        $uri1 = new Uri($path, new Query(), null, null, 'section1');
        $uri2 = new Uri($path, new Query(), null, null, 'section2');

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithNullVsNotNullFragment(): void
    {
        $path = new Path(['api', 'users']);
        $uri1 = new Uri($path, new Query(), null, null, null);
        $uri2 = new Uri($path, new Query(), null, null, 'section1');

        Assert::false($uri1->equals($uri2));
        Assert::false($uri2->equals($uri1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);
        $other = 'not a uri';

        Assert::false($uri->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::false($uri->equals(null));
    }

    public function testImplementsUriInterface(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::instanceOf($uri, UriInterface::class);
    }

    public function testPropertiesAreReadonly(): void
    {
        $path = new Path(['api', 'users']);
        $query = new Query(['page' => '1']);
        $scheme = Scheme::from('https');
        $authority = new Authority('example.com', 443);
        $fragment = 'section1';

        $uri = new Uri($path, $query, $scheme, $authority, $fragment);

        Assert::same($uri->path, $path);
        Assert::same($uri->query, $query);
        Assert::same($uri->scheme, $scheme);
        Assert::same($uri->authority, $authority);
        Assert::same($uri->fragment, $fragment);
    }

    public function testUserPropertyDelegatesToAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $userInfo = new UserInfo('testuser', 'testpass');
        $authority = new Authority('example.com', 8080, $userInfo);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same($uri->user, 'testuser');
    }

    public function testPasswordPropertyDelegatesToAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $userInfo = new UserInfo('testuser', 'testpass');
        $authority = new Authority('example.com', 8080, $userInfo);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same($uri->password, 'testpass');
    }

    public function testHostPropertyDelegatesToAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $authority = new Authority('example.com', 8080);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same($uri->host, 'example.com');
    }

    public function testPortPropertyDelegatesToAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $authority = new Authority('example.com', 8080);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::same($uri->port, 8080);
    }

    public function testUserPropertyReturnsNullWhenNoAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::null($uri->user);
    }

    public function testPasswordPropertyReturnsNullWhenNoAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::null($uri->password);
    }

    public function testHostPropertyReturnsNullWhenNoAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::null($uri->host);
    }

    public function testPortPropertyReturnsNullWhenNoAuthority(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path);

        Assert::null($uri->port);
    }

    public function testUserPropertyReturnsNullWhenAuthorityHasNoUserInfo(): void
    {
        $path = new Path(['api', 'users']);
        $authority = new Authority('example.com', 8080);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::null($uri->user);
    }

    public function testPasswordPropertyReturnsNullWhenAuthorityHasNoUserInfo(): void
    {
        $path = new Path(['api', 'users']);
        $authority = new Authority('example.com', 8080);
        $uri = new Uri($path, new Query(), null, $authority);

        Assert::null($uri->password);
    }

    public function testEdgeCaseEmptyFragment(): void
    {
        $path = new Path(['api', 'users']);
        $uri = new Uri($path, new Query(), null, null, '');

        Assert::same($uri->fragment, '');
        Assert::same((string) $uri, '/api/users#');
        Assert::same($uri->toString(), '/api/users#');
    }

    public function testEdgeCaseFragmentWithSpecialCharacters(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'section/with/slashes?and=query#hash';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::same((string) $uri, '/api/users#section%2Fwith%2Fslashes%3Fand%3Dquery%23hash');
        Assert::same($uri->toString(), '/api/users#section%2Fwith%2Fslashes%3Fand%3Dquery%23hash');
    }

    public function testEdgeCaseFragmentWithUnicode(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'секция с пробелами';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::same((string) $uri, '/api/users#%D1%81%D0%B5%D0%BA%D1%86%D0%B8%D1%8F%20%D1%81%20%D0%BF%D1%80%D0%BE%D0%B1%D0%B5%D0%BB%D0%B0%D0%BC%D0%B8');
        Assert::same($uri->toString(), '/api/users#%D1%81%D0%B5%D0%BA%D1%86%D0%B8%D1%8F%20%D1%81%20%D0%BF%D1%80%D0%BE%D0%B1%D0%B5%D0%BB%D0%B0%D0%BC%D0%B8');
    }

    public function testEdgeCaseFragmentWithEmoji(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = 'section😀with😀emoji';
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::same((string) $uri, '/api/users#section%F0%9F%98%80with%F0%9F%98%80emoji');
        Assert::same($uri->toString(), '/api/users#section%F0%9F%98%80with%F0%9F%98%80emoji');
    }

    public function testEdgeCaseVeryLongFragment(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = \str_repeat('a', 1000);
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::string((string) $uri)->contains($fragment);
        Assert::string($uri->toString())->contains($fragment);
    }

    public function testEdgeCaseNullByteInFragment(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = "section\0with\0null\0bytes";
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::string((string) $uri)->contains('%00');
        Assert::string($uri->toString())->contains('%00');
    }

    public function testEdgeCaseControlCharactersInFragment(): void
    {
        $path = new Path(['api', 'users']);
        $fragment = "section\x00\x01\x02with\x03\x04\x05control";
        $uri = new Uri($path, new Query(), null, null, $fragment);

        Assert::same($uri->fragment, $fragment);
        Assert::string((string) $uri)->contains('%00');
        Assert::string((string) $uri)->contains('%01');
        Assert::string((string) $uri)->contains('%02');
        Assert::string((string) $uri)->contains('%03');
        Assert::string((string) $uri)->contains('%04');
        Assert::string((string) $uri)->contains('%05');
    }

    public function testComplexUriExample(): void
    {
        $path = new Path(['api', 'v1', 'users', '123']);
        $query = new Query(['include' => ['profile', 'posts'], 'page' => '1', 'limit' => '10']);
        $scheme = Scheme::from('https');
        $userInfo = new UserInfo('admin', 'secret123');
        $authority = new Authority('api.example.com', 443, $userInfo);
        $fragment = 'user-details';

        $uri = new Uri($path, $query, $scheme, $authority, $fragment);

        $expected = 'https://admin:secret123@api.example.com:443/api/v1/users/123?include%5B0%5D=profile&include%5B1%5D=posts&page=1&limit=10#user-details';

        Assert::same((string) $uri, $expected);
        Assert::same($uri->toString(), $expected);
        Assert::same($uri->user, 'admin');
        Assert::same($uri->password, 'secret123');
        Assert::same($uri->host, 'api.example.com');
        Assert::same($uri->port, 443);
    }
}
