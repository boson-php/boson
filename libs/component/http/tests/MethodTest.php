<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Exception\InvalidMethodException;
use Boson\Contracts\Http\Component\MethodInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class MethodTest
{
    /**
     * @link https://httpwg.org/specs/rfc9110.html#method.overview
     */
    #[DataSet([Method::Get, true, true])]
    #[DataSet([Method::Head, true, true])]
    #[DataSet([Method::Options, true, true])]
    #[DataSet([Method::Trace, true, true])]
    #[DataSet([Method::Put, true, false])]
    #[DataSet([Method::Delete, true, false])]
    #[DataSet([Method::Post, false, false])]
    #[DataSet([Method::Patch, false, false])]
    #[DataSet([Method::Connect, false, false])]
    #[DataSet([Method::Query, true, true])]
    public function testPredefinedMethodSemantics(MethodInterface $method, bool $idempotent, bool $safe): void
    {
        Assert::same($method->isIdempotent, $idempotent);
        Assert::same($method->isSafe, $safe);
        Assert::same(Method::of($method->name), $method);
        Assert::same($method->toString(), $method->name);
        Assert::same((string) $method, $method->name);
    }

    public function testIsBuiltin(): void
    {
        Assert::true(Method::isBuiltin('GET'));
        Assert::true(Method::isBuiltin('post'));
        Assert::false(Method::isBuiltin('PROPFIND'));
    }

    public function testNonStandardMethodIsCreated(): void
    {
        $method = Method::of('PROPFIND');

        Assert::same($method->name, 'PROPFIND');
        Assert::null($method->isIdempotent);
        Assert::null($method->isSafe);
        Assert::null(Method::tryFrom('PROPFIND'));
    }

    #[DataSet(['get', Method::Get])]
    #[DataSet(['Post', Method::Post])]
    #[DataSet(['patch', Method::Patch])]
    #[DataSet(['query', Method::Query])]
    public function testPredefinedMethodIsCaseInsensitive(string $name, MethodInterface $expected): void
    {
        Assert::same(Method::of($name), $expected);
        Assert::same(Method::tryFrom($name), $expected);
        Assert::same(Method::from($name), $expected);
    }

    /**
     * All the registered methods are uppercase, so the case of the
     * non-standard method is normalized too.
     */
    public function testNonStandardMethodIsUppercased(): void
    {
        $method = Method::of('propfind');

        Assert::same($method->name, 'PROPFIND');
        Assert::true($method->equals(Method::of('PROPFIND')));
    }

    #[DataSet(['GET'], 'uppercase')]
    #[DataSet(['get'], 'lowercase')]
    public function testMethodWithPredefinedNameIsCreated(string $name): void
    {
        $method = new Method($name);

        Assert::same($method->name, 'GET');
        Assert::null($method->isIdempotent);
        Assert::null($method->isSafe);
        Assert::notSame($method, Method::Get);
        Assert::true($method->equals(Method::Get));
    }

    public function testNonStandardMethodIsReused(): void
    {
        $method = Method::of('PROPFIND');

        Assert::same(Method::of('PROPFIND'), $method);
        Assert::same(Method::of('propfind'), $method);
        Assert::notSame(Method::of('MKCOL'), $method);
        Assert::notSame(new Method('PROPFIND'), $method);
    }

    public function testUnusedNonStandardMethodIsNotKept(): void
    {
        $reference = \WeakReference::create(Method::of('UNUSED'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testNonStandardMethodIsCreatedByFunction(): void
    {
        $method = Method::of('report', static fn(Method $base): Method => new Method(
            name: $base->name,
            isIdempotent: true,
            isSafe: true,
        ));

        Assert::same($method->name, 'REPORT');
        Assert::true($method->isIdempotent);
        Assert::true($method->isSafe);
        Assert::same(Method::of('REPORT'), $method);
    }

    public function testReusedMethodIsNotCreatedAgain(): void
    {
        $method = Method::of('SEARCH');

        $actual = Method::of('SEARCH', static function (): never {
            Assert::fail('The function must not be called');
        });

        Assert::same($actual, $method);
    }

    public function testPredefinedMethodIsNotReplaced(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new Method('PROPFIND');

        Assert::same(Method::of('post', $otherwise), Method::Post);
        Assert::same(Method::of($given, $otherwise), $given);
    }

    public function testNonStandardMethodSemantics(): void
    {
        $method = new Method('propfind', isIdempotent: true, isSafe: true);

        Assert::same($method->name, 'PROPFIND');
        Assert::true($method->isIdempotent);
        Assert::true($method->isSafe);
    }

    public function testGivenMethodIsReturnedAsIs(): void
    {
        $method = new Method('PROPFIND');

        Assert::same(Method::of($method), $method);
    }

    public function testStringableMethodIsCreated(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                return 'POST';
            }
        };

        Assert::same(Method::of($stringable), Method::Post);
    }

    public function testMethodsAreEqualByName(): void
    {
        Assert::true(new Method('PROPFIND')->equals(Method::of('propfind')));
        Assert::false(Method::Get->equals(Method::Post));
        Assert::false(Method::Get->equals('GET'));
    }

    /**
     * The method name is a token of the RFC 9110.
     */
    #[DataSet([''], 'empty')]
    #[DataSet(['GET /'], 'space')]
    #[DataSet(["GET\r\n"], 'line break')]
    #[DataSet(['GET:'], 'separator')]
    public function testInvalidMethodIsRejected(string $name): never
    {
        Expect::exception(InvalidMethodException::class);

        Method::of($name);
    }

    public function testCasesAreResolvable(): void
    {
        Assert::count(Method::cases(), 10);

        foreach (Method::cases() as $case) {
            Assert::same(Method::from($case->name), $case);
        }
    }

    public function testUnknownMethodIsRejectedByFrom(): never
    {
        Expect::exception(\ValueError::class);

        Method::from('PROPFIND');
    }
}
