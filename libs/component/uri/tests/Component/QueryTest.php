<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Query;
use Boson\Component\Uri\Exception\InvalidQueryException;
use Boson\Contracts\Uri\Component\QueryInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class QueryTest
{
    public function testConstructorWithEmptyParameters(): void
    {
        $query = new Query();

        Assert::same($query->count(), 0);
        Assert::same((string) $query, '');
        Assert::same($query->toString(), '');
        Assert::same($query->toArray(), []);
    }

    public function testConstructorWithMultipleParameters(): void
    {
        $query = new Query(['name' => 'value', 'age' => '25']);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, 'name=value&age=25');
        Assert::same($query->toString(), 'name=value&age=25');
        Assert::same($query->toArray(), ['name' => 'value', 'age' => '25']);
    }

    public function testConstructorWithArrayParameter(): void
    {
        $query = new Query(['tags' => ['php', 'test']]);

        Assert::same($query->count(), 1);
        Assert::same($query->toString(), 'tags%5B0%5D=php&tags%5B1%5D=test');
        Assert::same($query->toArray(), ['tags' => ['php', 'test']]);
    }

    public function testParameterWithoutValue(): void
    {
        $query = new Query(['debug' => null, 'name' => 'value']);

        Assert::true($query->has('debug'));
        Assert::null($query->get('debug', 'default'));
        Assert::same($query->toString(), 'debug&name=value');
    }

    public function testHas(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::true($query->has('name'));
        Assert::false($query->has('age'));
        Assert::false($query->has(''));
        Assert::false(new Query()->has('name'));
    }

    public function testGet(): void
    {
        $query = new Query(['name' => 'value', 'age' => '25']);

        Assert::same($query->get('name'), 'value');
        Assert::same($query->get('age'), '25');
        Assert::null($query->get('missing'));
        Assert::same($query->get('missing', 'default'), 'default');
    }

    public function testGetWithArrayParameterReturnsDefault(): void
    {
        $query = new Query(['tags' => ['php', 'test']]);

        Assert::null($query->get('tags'));
        Assert::same($query->get('tags', 'default'), 'default');
    }

    public function testGetAsInt(): void
    {
        $query = new Query(['age' => '25', 'count' => '0', 'nan' => 'not-a-number', 'float' => '25.5']);

        Assert::same($query->getAsInt('age'), 25);
        Assert::same($query->getAsInt('count'), 0);
        Assert::null($query->getAsInt('nan'));
        Assert::null($query->getAsInt('float'));
        Assert::same($query->getAsInt('nan', 42), 42);
        Assert::same($query->getAsInt('missing', 42), 42);
    }

    public function testGetAsIntWithArrayParameterReturnsDefault(): void
    {
        $query = new Query(['numbers' => ['25', '30']]);

        Assert::null($query->getAsInt('numbers'));
        Assert::same($query->getAsInt('numbers', 42), 42);
    }

    public function testGetAsBool(): void
    {
        $query = new Query(['a' => 'true', 'b' => '0', 'c' => 'yes', 'd' => 'off', 'e' => 'invalid']);

        Assert::true($query->getAsBool('a'));
        Assert::false($query->getAsBool('b'));
        Assert::true($query->getAsBool('c'));
        Assert::false($query->getAsBool('d'));
        Assert::null($query->getAsBool('e'));
        Assert::true($query->getAsBool('e', true));
    }

    public function testGetAsBoolReturnsDefaultWithoutScalarValue(): void
    {
        $query = new Query(['flag' => null, 'list' => ['1']]);

        Assert::true($query->getAsBool('missing', true));
        Assert::true($query->getAsBool('flag', true));
        Assert::true($query->getAsBool('list', true));
        Assert::null($query->getAsBool('missing'));
    }

    public function testGetAsArray(): void
    {
        $query = new Query(['tags' => ['php', 'test'], 'empty' => [], 'name' => 'value']);

        Assert::same($query->getAsArray('tags'), ['php', 'test']);
        Assert::same($query->getAsArray('empty'), []);
        Assert::same($query->getAsArray('name'), []);
        Assert::same($query->getAsArray('name', ['default']), ['default']);
        Assert::same($query->getAsArray('missing', ['default']), ['default']);
    }

    public function testIterationYieldsStringKeys(): void
    {
        $query = new Query(['name' => 'value', 5 => 'five', 'tags' => ['php', 'test']]);

        $keys = $values = [];

        foreach ($query as $key => $value) {
            $keys[] = $key;
            $values[] = $value;
        }

        Assert::same($keys, ['name', '5', 'tags']);
        Assert::same($values, ['value', 'five', ['php', 'test']]);
    }

    public function testNumericKeys(): void
    {
        $query = new Query(['123' => 'value', 456 => 'test']);

        Assert::same($query->toString(), '123=value&456=test');
        Assert::true($query->has('123'));
        Assert::same($query->get('456'), 'test');
    }

    public function testArrayAccess(): void
    {
        $query = new Query(['name' => 'value', 'tags' => ['php']]);

        Assert::true(isset($query['name']));
        Assert::false(isset($query['missing']));
        Assert::same($query['name'], 'value');
        Assert::same($query['tags'], ['php']);
        Assert::null($query['missing']);
    }

    public function testOffsetSetThrows(): never
    {
        $query = new Query();

        Expect::exception(\BadMethodCallException::class);

        $query->offsetSet('name', 'value');
    }

    public function testOffsetUnsetThrows(): never
    {
        $query = new Query(['name' => 'value']);

        Expect::exception(\BadMethodCallException::class);

        $query->offsetUnset('name');
    }

    public function testCount(): void
    {
        $query = new Query(['name' => 'value', 'tags' => ['php', 'test']]);

        Assert::same($query->count(), 2);
        Assert::same(\count($query), 2);
    }

    public function testEqualsWithSameInstance(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::true($query->equals($query));
    }

    public function testEqualsWithIdenticalQuery(): void
    {
        $query1 = new Query(['name' => 'value', 'age' => '25']);
        $query2 = new Query(['name' => 'value', 'age' => '25']);

        Assert::true($query1->equals($query2));
        Assert::true($query2->equals($query1));
    }

    public function testEqualsWithDifferentParameters(): void
    {
        $query1 = new Query(['name' => 'value']);

        Assert::false($query1->equals(new Query(['name' => 'different'])));
        Assert::false($query1->equals(new Query(['name' => 'value', 'age' => '25'])));
        Assert::false($query1->equals(new Query(['name' => ['value']])));
        Assert::false($query1->equals(new Query(['name' => null])));
        Assert::false($query1->equals(new Query()));
    }

    public function testEqualsWithNonQuery(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::false($query->equals('name=value'));
        Assert::false($query->equals(null));
    }

    public function testEqualsWithEmptyQueries(): void
    {
        Assert::true(new Query()->equals(new Query()));
    }

    public function testFrom(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same(Query::from($query), $query);
    }

    public function testImplementsInterfaces(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::instanceOf($query, QueryInterface::class);
        Assert::instanceOf($query, \IteratorAggregate::class);
        Assert::instanceOf($query, \Countable::class);
    }

    #[DataSet([['user name' => 'user@domain.com'], 'user%20name=user@domain.com'], 'space and at')]
    #[DataSet([['param/name' => 'value?test'], 'param/name=value?test'], 'slash and question')]
    #[DataSet([['redirect' => 'https://example.com/a?b=1'], 'redirect=https://example.com/a?b%3D1'], 'url value')]
    #[DataSet([['a;b' => "c'd"], "a%3Bb=c'd"], 'semicolon')]
    #[DataSet([['a' => 'b+c&d=e'], 'a=b%2Bc%26d%3De'], 'plus, ampersand and equals')]
    #[DataSet([['résumé' => 'résumé'], 'r%C3%A9sum%C3%A9=r%C3%A9sum%C3%A9'], 'unicode')]
    #[DataSet([['user😀name' => 'pass😀word'], 'user%F0%9F%98%80name=pass%F0%9F%98%80word'], 'emoji')]
    #[DataSet([['tags' => ['php test', 'unit test']], 'tags%5B0%5D=php%20test&tags%5B1%5D=unit%20test'], 'array')]
    #[DataSet([['' => 'value'], '=value'], 'empty name')]
    #[DataSet([['name' => ''], 'name='], 'empty value')]
    #[DataSet([['' => ''], '='], 'empty name and value')]
    #[DataSet([['tags' => ['', 'php']], 'tags%5B0%5D=&tags%5B1%5D=php'], 'array with empty values')]
    public function testUrlEncode(array $parameters, string $expected): void
    {
        $query = new Query($parameters);

        Assert::same($query->toString(), $expected);
        Assert::same((string) $query, $expected);
    }

    public function testValuesAreDecoded(): void
    {
        $query = new Query(['user name' => 'a b']);

        Assert::same($query->get('user name'), 'a b');
        Assert::same($query->toString(), 'user%20name=a%20b');
    }

    public function testToStringSkipsEmptyArrayWithoutEmptyPair(): void
    {
        $query = new Query(['a' => '1', 'list' => [], 'b' => '2']);

        Assert::same($query->toString(), 'a=1&b=2');
    }

    public function testToStringKeepsNestedParameterWithoutValue(): void
    {
        $query = new Query(['a' => ['x' => null, 'y' => '1']]);

        Assert::same($query->toString(), 'a%5Bx%5D&a%5By%5D=1');
    }

    public function testOffsetOfInvalidTypeIsMissing(): void
    {
        $query = new Query(['a' => 'b']);

        Assert::false(isset($query[[]]));
        Assert::null($query[[]]);
    }

    public function testIntegerOffsetIsAccessible(): void
    {
        $query = new Query([0 => 'a']);

        Assert::true(isset($query[0]));
        Assert::same($query[0], 'a');
    }

    public function testJsonSerializeReturnsString(): void
    {
        Assert::same(\json_encode(new Query(['page' => '2'])), '"page=2"');
    }

    public function testGetAsIntRejectsLeadingZeros(): void
    {
        $query = new Query(['a' => '05', 'b' => '0']);

        Assert::null($query->getAsInt('a'));
        Assert::same($query->getAsInt('b'), 0);
    }

    #[DataSet([['page' => 2], '"page"', 'int'], 'int')]
    #[DataSet([['debug' => true], '"debug"', 'bool'], 'bool')]
    #[DataSet([['tags' => ['a', 1.5]], '"tags[1]"', 'float'], 'nested float')]
    #[DataSet([['a' => ['b' => ['c' => new \stdClass()]]], '"a[b][c]"', 'stdClass'], 'deeply nested object')]
    public function testNonStringValueThrows(array $parameters, string $name, string $type): never
    {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining($name)
            ->withMessageContaining($type . ' given');

        new Query($parameters);
    }
}
