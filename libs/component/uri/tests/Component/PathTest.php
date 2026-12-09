<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Exception\InvalidPathException;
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
        Expect::exception(InvalidPathException::class);

        new Path([], true);
    }

    public function testRootlessPathWithLeadingEmptySegmentThrows(): never
    {
        Expect::exception(InvalidPathException::class);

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

    #[DataSet(['user name@domain.com', 'user%20name@domain.com'], 'space and at')]
    #[DataSet(['user/name', 'user%2Fname'], 'slash')]
    #[DataSet(['user?param=value', 'user%3Fparam=value'], 'query chars')]
    #[DataSet(['résumé', 'r%C3%A9sum%C3%A9'], 'unicode')]
    #[DataSet(['user😀name', 'user%F0%9F%98%80name'], 'emoji')]
    #[DataSet(['user%name', 'user%25name'], 'percent')]
    #[DataSet(['user+name', 'user+name'], 'plus')]
    #[DataSet(['user#name', 'user%23name'], 'hash')]
    #[DataSet(['user[name]', 'user%5Bname%5D'], 'brackets')]
    #[DataSet(["user'name", "user'name"], 'single quote')]
    #[DataSet(['a:b', 'a:b'], 'colon')]
    #[DataSet(['!$&()*,;=', '!$&()*,;='], 'sub-delims')]
    #[DataSet(['user~name', 'user~name'], 'tilde is unreserved (RFC 3986, 2.3)')]
    #[DataSet(['user-name_1.0', 'user-name_1.0'], 'unreserved')]
    public function testUrlEncodeSegments(string $segment, string $expected): void
    {
        $path = new Path(['api', $segment], true);

        Assert::same($path->toString(), '/api/' . $expected);
        Assert::same((string) $path, '/api/' . $expected);
    }

    public function testOffsetOfInvalidTypeIsMissing(): void
    {
        $path = new Path(['users'], true);

        Assert::false(isset($path['0']));
        Assert::false(isset($path[[]]));
        Assert::null($path[[]]);
    }

    public function testJsonSerializeReturnsString(): void
    {
        Assert::same(\json_encode(new Path(['users', '42'], true)), '"\/users\/42"');
    }

    public function testNonListSegmentsThrow(): never
    {
        Expect::exception(InvalidPathException::class);

        new Path(['a' => 'users']);
    }

    public function testNonStringSegmentThrows(): never
    {
        Expect::exception(InvalidPathException::class)
            ->withMessageContaining('int given at index 1');

        new Path(['users', 42], true);
    }

    public function testEqualsComparesDecodedSegmentsOfAnotherImplementation(): void
    {
        $path = new Path(['a/b'], true);

        // Another implementation that encodes the segment in lowercase
        $other = $this->createForeignPath(['a/b'], '/a%2fb');

        Assert::true($path->equals($other));
        Assert::true(Path::from($other)->equals($other));
        Assert::false($path->equals($this->createForeignPath(['a', 'b'], '/a/b')));
    }

    #[DataSet([[], false, '', '/'], 'empty')]
    #[DataSet([[''], true, '', '/'], 'root')]
    #[DataSet([['a', 'b', ''], true, 'a/b', '/a/b'], 'trailing slash')]
    #[DataSet([['a', 'b', '', ''], true, 'a/b', '/a/b'], 'trailing slashes')]
    #[DataSet([['', 'a', 'b'], true, 'a/b', '/a/b'], 'leading double slash')]
    #[DataSet([['', '', ''], true, '', '/'], 'slashes only')]
    #[DataSet([['a', '', 'b'], true, 'a//b', '/a//b'], 'inner empty segment')]
    #[DataSet([['a', 'b'], false, 'a/b', '/a/b'], 'rootless')]
    #[DataSet([['a b', 'c/d'], true, 'a%20b/c%2Fd', '/a%20b/c%2Fd'], 'encoded')]
    public function testRelativeAndAbsoluteIgnoreEdgeSlashes(array $segments, bool $isAbsolute, string $relative, string $absolute): void
    {
        $path = new Path($segments, $isAbsolute);

        Assert::same($path->relative, $relative);
        Assert::same($path->absolute, $absolute);
    }

    /**
     * @param list<string> $segments
     */
    private function createForeignPath(array $segments, string $string): PathInterface
    {
        return new readonly class ($segments, $string) implements PathInterface, \IteratorAggregate {
            public bool $isAbsolute;
            public bool $isEmpty;
            public string $absolute;
            public string $relative;

            /**
             * @param list<string> $segments
             */
            public function __construct(
                private array $segments,
                private string $string,
            ) {
                $this->isAbsolute = true;
                $this->isEmpty = $segments === [];
                $this->absolute = $string;
                $this->relative = \substr($string, 1);
            }

            public function at(int $index): ?string
            {
                return $this->segments[$index] ?? null;
            }

            public function contains(string $segment): bool
            {
                return \in_array($segment, $this->segments, true);
            }

            public function count(): int
            {
                return \count($this->segments);
            }

            public function getIterator(): \Traversable
            {
                return new \ArrayIterator($this->segments);
            }

            public function offsetExists(mixed $offset): bool
            {
                return \is_int($offset) && isset($this->segments[$offset]);
            }

            public function offsetGet(mixed $offset): ?string
            {
                return \is_int($offset) ? $this->segments[$offset] ?? null : null;
            }

            public function offsetSet(mixed $offset, mixed $value): void {}

            public function offsetUnset(mixed $offset): void {}

            public function equals(mixed $other): bool
            {
                return $other === $this;
            }

            public function toString(): string
            {
                return $this->string;
            }

            public function __toString(): string
            {
                return $this->string;
            }
        };
    }
}
