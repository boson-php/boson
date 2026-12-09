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
        Assert::same($query->toString(), 'tags=php&tags=test');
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

    public function testGetReturnsLastValueOfList(): void
    {
        $query = new Query(['tags' => ['php', 'test']]);

        Assert::same($query->get('tags'), 'test');
        Assert::same($query->get('tags', 'default'), 'test');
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

    public function testGetAsIntReturnsLastValueOfList(): void
    {
        $query = new Query(['numbers' => ['25', '30']]);

        Assert::same($query->getAsInt('numbers'), 30);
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

        Assert::same($keys, ['name', '5', 'tags', 'tags']);
        Assert::same($values, ['value', 'five', 'php', 'test']);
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
        $query = new Query(['name' => 'value', 'tags' => ['php', 'test']]);

        Assert::true(isset($query['name']));
        Assert::false(isset($query['missing']));
        Assert::same($query['name'], 'value');
        Assert::same($query['tags'], ['php', 'test']);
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
        Assert::false($query1->equals(new Query(['name' => ['value', 'value']])));
        Assert::false($query1->equals(new Query(['name' => null])));
        Assert::false($query1->equals(new Query()));
    }

    public function testListIsRepeatedName(): void
    {
        $repeated = new Query((static function (): \Generator {
            yield 'tags' => 'a';
            yield 'tags' => 'b';
        })());

        Assert::true(new Query(['tags' => ['a', 'b']])->equals($repeated));
        Assert::true(new Query(['tags' => ['a']])->equals(new Query(['tags' => 'a'])));
        Assert::false(new Query(['tags' => []])->has('tags'));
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

    #[DataSet([['user name' => 'user@domain.com'], 'user+name=user%40domain.com'], 'space and at')]
    #[DataSet([['param/name' => 'value?test'], 'param%2Fname=value%3Ftest'], 'slash and question')]
    #[DataSet([['redirect' => 'https://example.com/a?b=1'], 'redirect=https%3A%2F%2Fexample.com%2Fa%3Fb%3D1'], 'url value')]
    #[DataSet([['a;b' => "c'd"], 'a%3Bb=c%27d'], 'semicolon')]
    #[DataSet([['a' => 'b+c&d=e'], 'a=b%2Bc%26d%3De'], 'plus, ampersand and equals')]
    #[DataSet([['résumé' => 'résumé'], 'r%C3%A9sum%C3%A9=r%C3%A9sum%C3%A9'], 'unicode')]
    #[DataSet([['user😀name' => 'pass😀word'], 'user%F0%9F%98%80name=pass%F0%9F%98%80word'], 'emoji')]
    #[DataSet([['tags' => ['php test', 'unit test']], 'tags=php+test&tags=unit+test'], 'array')]
    #[DataSet([['' => 'value'], '=value'], 'empty name')]
    #[DataSet([['name' => ''], 'name='], 'empty value')]
    #[DataSet([['' => ''], '='], 'empty name and value')]
    #[DataSet([['tags' => ['', 'php']], 'tags=&tags=php'], 'array with empty values')]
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
        Assert::same($query->toString(), 'user+name=a+b');
    }

    public function testToStringSkipsEmptyArrayWithoutEmptyPair(): void
    {
        $query = new Query(['a' => '1', 'list' => [], 'b' => '2']);

        Assert::same($query->toString(), 'a=1&b=2');
    }

    public function testToStringOfNestedMapThrows(): never
    {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining('"a"');

        new Query(['a' => ['x' => null, 'y' => '1']])->toString();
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
    #[DataSet([['tags' => ['a', 1.5]], '"tags"', 'float'], 'float in list')]
    #[DataSet([['user' => ['name' => 'x']], '"user"', 'array with keys or nested arrays'], 'nested map')]
    #[DataSet([['tags' => [['x']]], '"tags"', 'array with keys or nested arrays'], 'nested list')]
    public function testNonStringValueThrows(array $parameters, string $name, string $type): never
    {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining($name)
            ->withMessageContaining($type . ' given');

        new Query($parameters);
    }

    private static function repeated(): Query
    {
        return new Query((static function (): \Generator {
            yield 'a' => '1';
            yield 'b' => '2';
            yield 'a' => '3';
            yield 'debug' => null;
            yield 'debug' => 'x';
        })());
    }

    public function testRepeatedNameGetReturnsLastString(): void
    {
        $query = self::repeated();

        Assert::same($query->get('a'), '3');
        Assert::same($query->get('debug'), 'x');
        Assert::same($query->getAsInt('a'), 3);
    }

    public function testRepeatedNameIsArray(): void
    {
        $query = self::repeated();

        Assert::same($query->getAsArray('a'), ['1', '3']);
        Assert::same($query->getAsArray('b'), []);
        Assert::same($query['a'], ['1', '3']);
        Assert::same($query->toArray(), ['a' => ['1', '3'], 'b' => '2', 'debug' => [null, 'x']]);
    }

    public function testRepeatedNameIsCountedOnce(): void
    {
        Assert::same(\count(self::repeated()), 3);
    }

    public function testIterationKeepsRepeatedNamesAndOrder(): void
    {
        $pairs = [];

        foreach (self::repeated() as $name => $value) {
            $pairs[] = [$name, $value];
        }

        Assert::same($pairs, [['a', '1'], ['b', '2'], ['a', '3'], ['debug', null], ['debug', 'x']]);
    }

    public function testListOfRepeatedNameIsFlattened(): void
    {
        $query = new Query((static function (): \Generator {
            yield 'a' => '1';
            yield 'a' => ['2', '3'];
        })());

        Assert::same($query->getAsArray('a'), ['1', '2', '3']);
        Assert::same($query->get('a'), '3');
    }

    public function testEqualsComparesOrderAndRepeatedNames(): void
    {
        $query = self::repeated();

        Assert::true($query->equals(self::repeated()));
        Assert::false($query->equals(new Query($query->toArray())));
    }

    public function testFromKeepsRepeatedNames(): void
    {
        $query = self::repeated();
        $foreign = new class ($query) implements \IteratorAggregate, QueryInterface {
            public function __construct(private readonly Query $query) {}

            public function getIterator(): \Traversable
            {
                return $this->query->getIterator();
            }

            public function has(string $name): bool
            {
                return $this->query->has($name);
            }

            public function get(string $name, ?string $default = null): ?string
            {
                return $this->query->get($name, $default);
            }

            public function getAsInt(string $name, ?int $default = null): ?int
            {
                return $this->query->getAsInt($name, $default);
            }

            public function getAsBool(string $name, ?bool $default = null): ?bool
            {
                return $this->query->getAsBool($name, $default);
            }

            public function getAsArray(string $name, array $default = []): array
            {
                return $this->query->getAsArray($name, $default);
            }

            public function toArray(): array
            {
                return $this->query->toArray();
            }

            public function count(): int
            {
                return $this->query->count();
            }

            public function offsetExists(mixed $offset): bool
            {
                return $this->query->offsetExists($offset);
            }

            public function offsetGet(mixed $offset): mixed
            {
                return $this->query->offsetGet($offset);
            }

            public function offsetSet(mixed $offset, mixed $value): void {}

            public function offsetUnset(mixed $offset): void {}

            public function equals(mixed $other): bool
            {
                return false;
            }

            public function toString(): string
            {
                return $this->query->toString();
            }

            public function __toString(): string
            {
                return $this->query->toString();
            }
        };

        Assert::true(Query::from($foreign)->equals($query));
    }

    public function testInvalidNameThrows(): never
    {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining('float given');

        new Query((static function (): \Generator {
            yield 1.5 => 'x';
        })());
    }

    #[DataSet([['' => null]], 'without value')]
    #[DataSet([['' => ['x', null]]], 'list item without value')]
    public function testParameterWithoutNameAndValueThrows(array $parameters): never
    {
        Expect::exception(InvalidQueryException::class)
            ->withMessageContaining('without a name must have a value');

        new Query($parameters);
    }

    public function testParameterWithoutNameIsPrinted(): void
    {
        Assert::same(new Query(['' => ''])->toString(), '=');
        Assert::same(new Query(['' => ['x', '']])->toString(), '=x&=');
    }
}
