<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Exception\InvalidUriComponentException;
use Boson\Component\Uri\Component\Path;
use Boson\Contracts\Uri\Component\PathInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class PathTest
{
    public function testConstructorWithEmptySegments(): void
    {
        $path = new Path();

        Assert::same($path->count(), 0);
        Assert::true($path->isEmpty);
        Assert::false($path->isAbsolute);
        Assert::same((string) $path, '');
        Assert::same($path->toString(), '');
    }

    public function testRootPath(): void
    {
        $path = new Path([''], true);

        Assert::same($path->count(), 1);
        Assert::false($path->isEmpty);
        Assert::same($path->at(0), '');
        Assert::same($path->toString(), '/');
        Assert::same($path->relative, '');
        Assert::same($path->absolute, '/');
    }

    public function testConstructorWithSingleSegment(): void
    {
        $path = new Path(['api'], true);

        Assert::same($path->count(), 1);
        Assert::same((string) $path, '/api');
        Assert::same($path->toString(), '/api');
    }

    public function testRootlessPath(): void
    {
        $path = new Path(['api', 'users']);

        Assert::false($path->isAbsolute);
        Assert::same($path->toString(), 'api/users');
        Assert::same($path->relative, 'api/users');
        Assert::same($path->absolute, '/api/users');
    }

    public function testConstructorWithMultipleSegments(): void
    {
        $path = new Path(['api', 'users', '123'], true);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '/api/users/123');
        Assert::same($path->toString(), '/api/users/123');
    }

    public function testTrailingSlash(): void
    {
        $path = new Path(['a', ''], true);

        Assert::same($path->count(), 2);
        Assert::same($path->toString(), '/a/');
        Assert::same($path->relative, 'a');
        Assert::same($path->absolute, '/a');
    }

    public function testEmptyInnerSegment(): void
    {
        $path = new Path(['a', '', 'b'], true);

        Assert::same($path->count(), 3);
        Assert::same($path->toString(), '/a//b');
        Assert::same($path->relative, 'a//b');
    }

    public function testEdgeCaseMixedEmptyAndNonEmptySegments(): void
    {
        $path = new Path(['', 'api', '', 'users', ''], true);

        Assert::same($path->count(), 5);
        Assert::same($path->toString(), '//api//users/');
    }

    public function testAbsolutePathWithoutSegmentsThrows(): never
    {
        Expect::exception(InvalidUriComponentException::class);

        new Path([], true);
    }

    public function testRootlessPathWithLeadingEmptySegmentThrows(): never
    {
        Expect::exception(InvalidUriComponentException::class);

        new Path(['', 'api']);
    }

    public function testIteration(): void
    {
        $segments = ['api', 'users', '123'];
        $path = new Path($segments, true);

        Assert::same(\iterator_to_array($path), $segments);
    }

    public function testSegmentsAreDecoded(): void
    {
        $path = new Path(['user name'], true);

        Assert::same($path->at(0), 'user name');
        Assert::same($path[0], 'user name');
        Assert::true($path->contains('user name'));
        Assert::same($path->toString(), '/user%20name');
    }

    public function testAt(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::same($path->at(0), 'api');
        Assert::same($path->at(1), 'users');
        Assert::null($path->at(2));
        Assert::null($path->at(-1));
    }

    public function testContains(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::true($path->contains('users'));
        Assert::false($path->contains('posts'));
    }

    public function testArrayAccess(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::true(isset($path[0]));
        Assert::false(isset($path[2]));
        Assert::same($path[1], 'users');
        Assert::null($path[2]);
    }

    public function testOffsetSetThrows(): never
    {
        $path = new Path(['api'], true);

        Expect::exception(\BadMethodCallException::class);

        $path->offsetSet(0, 'other');
    }

    public function testOffsetUnsetThrows(): never
    {
        $path = new Path(['api'], true);

        Expect::exception(\BadMethodCallException::class);

        $path->offsetUnset(0);
    }

    public function testCount(): void
    {
        $path = new Path(['api', 'users', '123'], true);

        Assert::same($path->count(), 3);
        Assert::same(\count($path), 3);
    }

    public function testEqualsWithSameInstance(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::true($path->equals($path));
    }

    public function testEqualsWithIdenticalPath(): void
    {
        $path1 = new Path(['api', 'users', '123'], true);
        $path2 = new Path(['api', 'users', '123'], true);

        Assert::true($path1->equals($path2));
        Assert::true($path2->equals($path1));
    }

    public function testEqualsWithDifferentSegments(): void
    {
        $path1 = new Path(['api', 'users'], true);
        $path2 = new Path(['api', 'posts'], true);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testEqualsWithDifferentSegmentCount(): void
    {
        $path1 = new Path(['api', 'users'], true);
        $path2 = new Path(['api', 'users', '123'], true);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testEqualsWithDifferentAbsoluteness(): void
    {
        $path1 = new Path(['api'], true);
        $path2 = new Path(['api']);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testEqualsWithTrailingSlash(): void
    {
        $path1 = new Path(['api'], true);
        $path2 = new Path(['api', ''], true);

        Assert::false($path1->equals($path2));
    }

    public function testEqualsWithNonPath(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::false($path->equals('/api/users'));
        Assert::false($path->equals(null));
    }

    public function testEqualsWithEmptyPaths(): void
    {
        Assert::true(new Path()->equals(new Path()));
        Assert::true(new Path([''], true)->equals(new Path([''], true)));
        Assert::false(new Path()->equals(new Path([''], true)));
    }

    public function testFrom(): void
    {
        $path = new Path(['api'], true);

        Assert::same(Path::from($path), $path);
    }

    public function testImplementsInterfaces(): void
    {
        $path = new Path(['api', 'users'], true);

        Assert::instanceOf($path, PathInterface::class);
        Assert::instanceOf($path, \IteratorAggregate::class);
        Assert::instanceOf($path, \Countable::class);
    }

    #[DataSet(['user name@domain.com', 'user%20name%40domain.com'], 'space and at')]
    #[DataSet(['user/name', 'user%2Fname'], 'slash')]
    #[DataSet(['user?param=value', 'user%3Fparam%3Dvalue'], 'query chars')]
    #[DataSet(['résumé', 'r%C3%A9sum%C3%A9'], 'unicode')]
    #[DataSet(['user😀name', 'user%F0%9F%98%80name'], 'emoji')]
    #[DataSet(['user%name', 'user%25name'], 'percent')]
    #[DataSet(['user+name', 'user%2Bname'], 'plus')]
    #[DataSet(['user#name', 'user%23name'], 'hash')]
    #[DataSet(['user[name]', 'user%5Bname%5D'], 'brackets')]
    #[DataSet(["user'name", 'user%27name'], 'single quote')]
    #[DataSet(['user~name', 'user~name'], 'tilde is unreserved (RFC 3986, 2.3)')]
    #[DataSet(['user-name_1.0', 'user-name_1.0'], 'unreserved')]
    public function testUrlEncodeSegments(string $segment, string $expected): void
    {
        $path = new Path(['api', $segment], true);

        Assert::same($path->toString(), '/api/' . $expected);
        Assert::same((string) $path, '/api/' . $expected);
    }
}
