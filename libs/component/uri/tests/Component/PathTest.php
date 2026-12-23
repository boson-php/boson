<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Path;
use Boson\Contracts\Uri\Component\PathInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class PathTest
{
    public function testConstructorWithEmptySegments(): void
    {
        $path = new Path();

        Assert::same($path->count(), 0);
        Assert::same((string) $path, '/');
        Assert::same($path->toString(), '/');
    }

    public function testConstructorWithSingleSegment(): void
    {
        $path = new Path(['api']);

        Assert::same($path->count(), 1);
        Assert::same((string) $path, '/api');
        Assert::same($path->toString(), '/api');
    }

    public function testConstructorWithMultipleSegments(): void
    {
        $path = new Path(['api', 'users', '123']);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '/api/users/123');
        Assert::same($path->toString(), '/api/users/123');
    }

    public function testConstructorWithEmptyStringSegments(): void
    {
        $path = new Path(['', 'api', '']);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '//api/');
        Assert::same($path->toString(), '//api/');
    }

    public function testConstructorWithIterator(): void
    {
        $iterator = new \ArrayIterator(['api', 'users']);
        $path = new Path($iterator);

        Assert::same($path->count(), 2);
        Assert::same((string) $path, '/api/users');
        Assert::same($path->toString(), '/api/users');
    }

    public function testConstructorWithGenerator(): void
    {
        $generator = (function (): \Generator {
            yield 'api';
            yield 'users';
            yield '123';
        })();
        $path = new Path($generator);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '/api/users/123');
        Assert::same($path->toString(), '/api/users/123');
    }

    public function testGetIterator(): void
    {
        $segments = ['api', 'users', '123'];
        $path = new Path($segments);

        $iterator = $path->getIterator();
        Assert::instanceOf($iterator, \ArrayIterator::class);

        $result = [];
        foreach ($iterator as $segment) {
            $result[] = $segment;
        }

        Assert::same($result, $segments);
    }

    public function testIteration(): void
    {
        $segments = ['api', 'users', '123'];
        $path = new Path($segments);

        $result = [];
        foreach ($path as $segment) {
            $result[] = $segment;
        }

        Assert::same($result, $segments);
    }

    public function testCount(): void
    {
        $path = new Path(['api', 'users', '123']);

        Assert::same($path->count(), 3);
        Assert::same(\count($path), 3);
    }

    public function testCountWithEmptyPath(): void
    {
        $path = new Path();

        Assert::same($path->count(), 0);
        Assert::same(\count($path), 0);
    }

    public function testEqualsWithSameInstance(): void
    {
        $path = new Path(['api', 'users']);

        Assert::true($path->equals($path));
    }

    public function testEqualsWithIdenticalPath(): void
    {
        $path1 = new Path(['api', 'users', '123']);
        $path2 = new Path(['api', 'users', '123']);

        Assert::true($path1->equals($path2));
        Assert::true($path2->equals($path1));
    }

    public function testEqualsWithDifferentSegments(): void
    {
        $path1 = new Path(['api', 'users']);
        $path2 = new Path(['api', 'posts']);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testEqualsWithDifferentSegmentCount(): void
    {
        $path1 = new Path(['api', 'users']);
        $path2 = new Path(['api', 'users', '123']);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $path = new Path(['api', 'users']);
        $other = 'not a path';

        Assert::false($path->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $path = new Path(['api', 'users']);

        Assert::false($path->equals(null));
    }

    public function testEqualsWithEmptyPaths(): void
    {
        $path1 = new Path();
        $path2 = new Path();

        Assert::true($path1->equals($path2));
        Assert::true($path2->equals($path1));
    }

    public function testEqualsWithEmptyVsNonEmptyPath(): void
    {
        $path1 = new Path();
        $path2 = new Path(['api']);

        Assert::false($path1->equals($path2));
        Assert::false($path2->equals($path1));
    }

    public function testImplementsPathInterface(): void
    {
        $path = new Path(['api', 'users']);

        Assert::instanceOf($path, PathInterface::class);
    }

    public function testImplementsIteratorAggregate(): void
    {
        $path = new Path(['api', 'users']);

        Assert::instanceOf($path, \IteratorAggregate::class);
    }

    public function testImplementsCountable(): void
    {
        $path = new Path(['api', 'users']);

        Assert::instanceOf($path, \Countable::class);
    }

    public function testUrlEncodeSegments(): void
    {
        $path = new Path(['api', 'user name', 'user@domain']);

        Assert::same((string) $path, '/api/user%20name/user%40domain');
        Assert::same($path->toString(), '/api/user%20name/user%40domain');
    }

    public function testUrlEncodeSpecialCharacters(): void
    {
        $path = new Path(['api', 'user/name', 'user?param=value']);

        Assert::same((string) $path, '/api/user%2Fname/user%3Fparam%3Dvalue');
        Assert::same($path->toString(), '/api/user%2Fname/user%3Fparam%3Dvalue');
    }

    public function testUrlEncodeUnicodeCharacters(): void
    {
        $path = new Path(['api', 'пользователь', 'résumé']);

        Assert::same((string) $path, '/api/%D0%BF%D0%BE%D0%BB%D1%8C%D0%B7%D0%BE%D0%B2%D0%B0%D1%82%D0%B5%D0%BB%D1%8C/r%C3%A9sum%C3%A9');
        Assert::same($path->toString(), '/api/%D0%BF%D0%BE%D0%BB%D1%8C%D0%B7%D0%BE%D0%B2%D0%B0%D1%82%D0%B5%D0%BB%D1%8C/r%C3%A9sum%C3%A9');
    }

    public function testUrlEncodeEmoji(): void
    {
        $path = new Path(['api', 'user😀name']);

        Assert::same((string) $path, '/api/user%F0%9F%98%80name');
        Assert::same($path->toString(), '/api/user%F0%9F%98%80name');
    }

    public function testUrlEncodePercentSign(): void
    {
        $path = new Path(['api', 'user%name']);

        Assert::same((string) $path, '/api/user%25name');
        Assert::same($path->toString(), '/api/user%25name');
    }

    public function testUrlEncodePlusSign(): void
    {
        $path = new Path(['api', 'user+name']);

        Assert::same((string) $path, '/api/user%2Bname');
        Assert::same($path->toString(), '/api/user%2Bname');
    }

    public function testUrlEncodeHashSign(): void
    {
        $path = new Path(['api', 'user#name']);

        Assert::same((string) $path, '/api/user%23name');
        Assert::same($path->toString(), '/api/user%23name');
    }

    public function testUrlEncodeAmpersand(): void
    {
        $path = new Path(['api', 'user&name']);

        Assert::same((string) $path, '/api/user%26name');
        Assert::same($path->toString(), '/api/user%26name');
    }

    public function testUrlEncodeEqualsSign(): void
    {
        $path = new Path(['api', 'user=name']);

        Assert::same((string) $path, '/api/user%3Dname');
        Assert::same($path->toString(), '/api/user%3Dname');
    }

    public function testUrlEncodeBrackets(): void
    {
        $path = new Path(['api', 'user[name]']);

        Assert::same((string) $path, '/api/user%5Bname%5D');
        Assert::same($path->toString(), '/api/user%5Bname%5D');
    }

    public function testUrlEncodeBraces(): void
    {
        $path = new Path(['api', 'user{name}']);

        Assert::same((string) $path, '/api/user%7Bname%7D');
        Assert::same($path->toString(), '/api/user%7Bname%7D');
    }

    public function testUrlEncodePipe(): void
    {
        $path = new Path(['api', 'user|name']);

        Assert::same((string) $path, '/api/user%7Cname');
        Assert::same($path->toString(), '/api/user%7Cname');
    }

    public function testUrlEncodeBackslash(): void
    {
        $path = new Path(['api', 'user\\name']);

        Assert::same((string) $path, '/api/user%5Cname');
        Assert::same($path->toString(), '/api/user%5Cname');
    }

    public function testUrlEncodeCaret(): void
    {
        $path = new Path(['api', 'user^name']);

        Assert::same((string) $path, '/api/user%5Ename');
        Assert::same($path->toString(), '/api/user%5Ename');
    }

    /**
     * @link https://datatracker.ietf.org/doc/html/rfc3986#section-2.3
     */
    public function testUrlEncodeTilde(): void
    {
        $path = new Path(['api', 'user~name']);

        Assert::same((string) $path, '/api/user~name');
        Assert::same($path->toString(), '/api/user~name');
    }

    public function testUrlEncodeSemicolon(): void
    {
        $path = new Path(['api', 'user;name']);

        Assert::same((string) $path, '/api/user%3Bname');
        Assert::same($path->toString(), '/api/user%3Bname');
    }

    public function testUrlEncodeComma(): void
    {
        $path = new Path(['api', 'user,name']);

        Assert::same((string) $path, '/api/user%2Cname');
        Assert::same($path->toString(), '/api/user%2Cname');
    }

    public function testUrlEncodeDollar(): void
    {
        $path = new Path(['api', 'user$name']);

        Assert::same((string) $path, '/api/user%24name');
        Assert::same($path->toString(), '/api/user%24name');
    }

    public function testUrlEncodeExclamation(): void
    {
        $path = new Path(['api', 'user!name']);

        Assert::same((string) $path, '/api/user%21name');
        Assert::same($path->toString(), '/api/user%21name');
    }

    public function testUrlEncodeAsterisk(): void
    {
        $path = new Path(['api', 'user*name']);

        Assert::same((string) $path, '/api/user%2Aname');
        Assert::same($path->toString(), '/api/user%2Aname');
    }

    public function testUrlEncodeSingleQuote(): void
    {
        $path = new Path(['api', "user'name"]);

        Assert::same((string) $path, '/api/user%27name');
        Assert::same($path->toString(), '/api/user%27name');
    }

    public function testUrlEncodeDoubleQuote(): void
    {
        $path = new Path(['api', 'user"name']);

        Assert::same((string) $path, '/api/user%22name');
        Assert::same($path->toString(), '/api/user%22name');
    }

    public function testUrlEncodeParentheses(): void
    {
        $path = new Path(['api', 'user(name)']);

        Assert::same((string) $path, '/api/user%28name%29');
        Assert::same($path->toString(), '/api/user%28name%29');
    }

    public function testUrlEncodeLessThan(): void
    {
        $path = new Path(['api', 'user<name']);

        Assert::same((string) $path, '/api/user%3Cname');
        Assert::same($path->toString(), '/api/user%3Cname');
    }

    public function testUrlEncodeGreaterThan(): void
    {
        $path = new Path(['api', 'user>name']);

        Assert::same((string) $path, '/api/user%3Ename');
        Assert::same($path->toString(), '/api/user%3Ename');
    }

    public function testUrlEncodeMultipleSpecialCharacters(): void
    {
        $path = new Path(['api', 'user name@domain.com']);

        Assert::same((string) $path, '/api/user%20name%40domain.com');
        Assert::same($path->toString(), '/api/user%20name%40domain.com');
    }

    public function testEdgeCaseSingleSlash(): void
    {
        $path = new Path(['']);

        Assert::same($path->count(), 1);
        Assert::same((string) $path, '/');
        Assert::same($path->toString(), '/');
    }

    public function testEdgeCaseMultipleEmptySegments(): void
    {
        $path = new Path(['', '', '']);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '///');
        Assert::same($path->toString(), '///');
    }

    public function testEdgeCaseMixedEmptyAndNonEmptySegments(): void
    {
        $path = new Path(['', 'api', '', 'users', '']);

        Assert::same($path->count(), 5);
        Assert::same((string) $path, '//api//users/');
        Assert::same($path->toString(), '//api//users/');
    }

    public function testEdgeCaseNumericSegments(): void
    {
        $path = new Path(['api', '123', '456']);

        Assert::same($path->count(), 3);
        Assert::same((string) $path, '/api/123/456');
        Assert::same($path->toString(), '/api/123/456');
    }

    public function testEdgeCaseMixedTypes(): void
    {
        $path = new Path(['api', '123', 'user-name', '']);

        Assert::same($path->count(), 4);
        Assert::same((string) $path, '/api/123/user-name/');
        Assert::same($path->toString(), '/api/123/user-name/');
    }

    public function testPropertiesAreReadonly(): void
    {
        $path = new Path(['api', 'users']);

        Assert::same($path->count(), 2);
        Assert::same((string) $path, '/api/users');
    }
}
