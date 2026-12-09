<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests\Component;

use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Component\Query\FormUrlEncodedQueryPrinter;
use Boson\Component\Uri\Component\Query\Rfc3986QueryPrinter;
use Boson\Component\Uri\Factory\Component\Query\FormUrlEncodedQueryFactory;
use Boson\Component\Uri\Factory\Component\Query\Rfc3986QueryFactory;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class QueryFactoryTest
{
    /**
     * @return list<array{string, string|array<array-key, mixed>|null}>
     */
    private static function pairs(iterable $query): array
    {
        $result = [];

        foreach ($query as $name => $value) {
            $result[] = [$name, $value];
        }

        return $result;
    }

    #[DataSet(['', []], 'empty')]
    #[DataSet(['a=1&b=2', [['a', '1'], ['b', '2']]], 'pairs')]
    #[DataSet(['debug&page=', [['debug', null], ['page', '']]], 'without value and empty value')]
    #[DataSet(['a=1=2', [['a', '1=2']]], 'value with equals')]
    #[DataSet(['q=a+b%20c%2B', [['q', 'a+b c+']]], 'plus is literal')]
    #[DataSet(['a=1&&b=2&', [['a', '1'], ['b', '2']]], 'empty pairs are skipped')]
    #[DataSet(['a=1&b=2&a=3', [['a', '1'], ['b', '2'], ['a', '3']]], 'repeated name keeps order')]
    #[DataSet(['a.b%20c=1&tags[]=x', [['a.b c', '1'], ['tags[]', 'x']]], 'name is kept as is')]
    public function testRfc3986QueryFactory(string $query, array $pairs): void
    {
        Assert::same(self::pairs(new Rfc3986QueryFactory()->createQueryFromString($query)), $pairs);
    }

    #[DataSet(['q=a+b%20c&debug&a=1&b=2&a=3'], 'repeated names')]
    #[DataSet(['a=%26%3D%23&b=%25'], 'encoded delimiters')]
    public function testRfc3986QueryFactoryStringIsKept(string $query): void
    {
        Assert::same(new Rfc3986QueryFactory()->createQueryFromString($query)->toString(), $query);
    }

    public function testRfc3986QueryFactoryRoundTrip(): void
    {
        $query = new Query((static function (): \Generator {
            yield 'q' => 'a+b &=#?';
            yield 'debug' => null;
            yield 'a' => '1';
            yield 'a' => '2';
        })(), new Rfc3986QueryPrinter());

        Assert::true(new Rfc3986QueryFactory()->createQueryFromString($query)->equals($query));
    }

    #[DataSet(['', []], 'empty')]
    #[DataSet(['q=a+b%2Bc%20d', [['q', 'a b+c d']]], 'plus is a space')]
    #[DataSet(['debug&page=', [['debug', null], ['page', '']]], 'without value and empty value')]
    #[DataSet(['a=1&b=2&a=3', [['a', '1'], ['b', '2'], ['a', '3']]], 'repeated name keeps order')]
    #[DataSet(['a.b+c=1&tags[]=x&&', [['a.b c', '1'], ['tags[]', 'x']]], 'name is kept as is')]
    public function testFormUrlEncodedQueryFactory(string $query, array $pairs): void
    {
        Assert::same(self::pairs(new FormUrlEncodedQueryFactory()->createQueryFromString($query)), $pairs);
    }

    #[DataSet(['q=a+b%2Bc&debug&a=1&b=2&a=3'], 'repeated names')]
    #[DataSet(['a=%26%3D%23&b=%25&c=%7E*-._'], 'encoded delimiters')]
    public function testFormUrlEncodedQueryFactoryStringIsKept(string $query): void
    {
        Assert::same(new FormUrlEncodedQueryFactory()->createQueryFromString($query)->toString(), $query);
    }

    public function testFormUrlEncodedQueryFactoryRoundTrip(): void
    {
        $query = new Query((static function (): \Generator {
            yield 'q' => 'a+b &=#?~';
            yield 'debug' => null;
            yield 'a' => '1';
            yield 'a' => '2';
        })(), new FormUrlEncodedQueryPrinter());

        Assert::true(new FormUrlEncodedQueryFactory()->createQueryFromString($query)->equals($query));
    }

    public function testPrinterIsUsed(): void
    {
        $form = new FormUrlEncodedQueryFactory(new Rfc3986QueryPrinter())->createQueryFromString('q=a+b');
        $rfc = new Rfc3986QueryFactory(new FormUrlEncodedQueryPrinter())->createQueryFromString('q=a%20b');

        Assert::same($form->toString(), 'q=a%20b');
        Assert::same($rfc->toString(), 'q=a+b');
    }

    #[DataSet([new Rfc3986QueryFactory()], 'rfc 3986')]
    #[DataSet([new FormUrlEncodedQueryFactory()], 'form urlencoded')]
    public function testQueryWithFragmentDelimiterThrows(UriQueryFactoryInterface $factory): never
    {
        Expect::exception(InvalidUriComponentExceptionInterface::class)
            ->withMessageContaining('"#"');

        $factory->createQueryFromString('a=1#b');
    }
}
