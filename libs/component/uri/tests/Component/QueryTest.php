<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Query;
use Boson\Contracts\Uri\Component\QueryInterface;
use Testo\Assert;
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

    public function testConstructorWithSingleParameter(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, 'name=value');
        Assert::same($query->toString(), 'name=value');
        Assert::same($query->toArray(), ['name' => 'value']);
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
        Assert::same((string) $query, 'tags%5B0%5D=php&tags%5B1%5D=test');
        Assert::same($query->toString(), 'tags%5B0%5D=php&tags%5B1%5D=test');
        Assert::same($query->toArray(), ['tags' => ['php', 'test']]);
    }

    public function testConstructorWithIterator(): void
    {
        $iterator = new \ArrayIterator(['name' => 'value', 'age' => '25']);
        $query = new Query($iterator);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, 'name=value&age=25');
        Assert::same($query->toString(), 'name=value&age=25');
        Assert::same($query->toArray(), ['name' => 'value', 'age' => '25']);
    }

    public function testHasWithExistingKey(): void
    {
        $query = new Query(['name' => 'value', 'age' => '25']);

        Assert::true($query->has('name'));
        Assert::true($query->has('age'));
    }

    public function testHasWithNonExistingKey(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::false($query->has('age'));
        Assert::false($query->has(''));
    }

    public function testHasWithEmptyQuery(): void
    {
        $query = new Query();

        Assert::false($query->has('name'));
    }

    public function testGetWithExistingKey(): void
    {
        $query = new Query(['name' => 'value', 'age' => '25']);

        Assert::same($query->get('name'), 'value');
        Assert::same($query->get('age'), '25');
    }

    public function testGetWithNonExistingKey(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::null($query->get('age'));
    }

    public function testGetWithNonExistingKeyAndDefault(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->get('age', 'default'), 'default');
    }

    public function testGetWithArrayParameter(): void
    {
        $query = new Query(['tags' => ['php', 'test']]);

        Assert::same($query->get('tags'), 'php');
    }

    public function testGetWithEmptyArrayParameter(): void
    {
        $query = new Query(['tags' => []]);

        Assert::same($query->get('tags'), '');
    }

    public function testGetAsIntWithValidInteger(): void
    {
        $query = new Query(['age' => '25', 'count' => '0']);

        Assert::same($query->getAsInt('age'), 25);
        Assert::same($query->getAsInt('count'), 0);
    }

    public function testGetAsIntWithInvalidInteger(): void
    {
        $query = new Query(['age' => 'not-a-number', 'count' => '25.5']);

        Assert::null($query->getAsInt('age'));
        Assert::null($query->getAsInt('count'));
    }

    public function testGetAsIntWithNonExistingKey(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::null($query->getAsInt('age'));
    }

    public function testGetAsIntWithNonExistingKeyAndDefault(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->getAsInt('age', 42), 42);
    }

    public function testGetAsIntWithArrayParameter(): void
    {
        $query = new Query(['numbers' => ['25', '30']]);

        Assert::same($query->getAsInt('numbers'), 25);
    }

    public function testGetAsArrayWithArrayParameter(): void
    {
        $query = new Query(['tags' => ['php', 'test', 'unit']]);

        Assert::same($query->getAsArray('tags'), ['php', 'test', 'unit']);
    }

    public function testGetAsArrayWithStringParameter(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->getAsArray('name'), ['value']);
    }

    public function testGetAsArrayWithNonExistingKey(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->getAsArray('age'), []);
    }

    public function testGetAsArrayWithNonExistingKeyAndDefault(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->getAsArray('age', ['default']), ['default']);
    }

    public function testGetAsArrayWithEmptyArrayParameter(): void
    {
        $query = new Query(['tags' => []]);

        Assert::same($query->getAsArray('tags'), []);
    }

    public function testToArray(): void
    {
        $parameters = ['name' => 'value', 'age' => '25', 'tags' => ['php', 'test']];
        $query = new Query($parameters);

        Assert::same($query->toArray(), $parameters);
    }

    public function testToArrayWithEmptyQuery(): void
    {
        $query = new Query();

        Assert::same($query->toArray(), []);
    }

    public function testGetIterator(): void
    {
        $query = new Query(['name' => 'value', 'tags' => ['php', 'test']]);

        $iterator = $query->getIterator();
        Assert::instanceOf($iterator, \Traversable::class);

        $result = [];
        foreach ($iterator as $key => $value) {
            $result[$key] = $value;
        }

        $expected = [
            'name' => 'value',
            'tags[0]' => 'php',
            'tags[1]' => 'test',
        ];

        Assert::same($result, $expected);
    }

    public function testIteration(): void
    {
        $query = new Query(['name' => 'value', 'tags' => ['php', 'test']]);

        $result = [];
        foreach ($query as $key => $value) {
            $result[$key] = $value;
        }

        $expected = [
            'name' => 'value',
            'tags[0]' => 'php',
            'tags[1]' => 'test',
        ];

        Assert::same($result, $expected);
    }

    public function testCount(): void
    {
        $query = new Query(['name' => 'value', 'age' => '25']);

        Assert::same($query->count(), 2);
        Assert::same(\count($query), 2);
    }

    public function testCountWithEmptyQuery(): void
    {
        $query = new Query();

        Assert::same($query->count(), 0);
        Assert::same(\count($query), 0);
    }

    public function testCountWithArrayParameter(): void
    {
        $query = new Query(['tags' => ['php', 'test']]);

        Assert::same($query->count(), 1);
        Assert::same(\count($query), 1);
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
        $query2 = new Query(['name' => 'different']);

        Assert::false($query1->equals($query2));
        Assert::false($query2->equals($query1));
    }

    public function testEqualsWithDifferentParameterCount(): void
    {
        $query1 = new Query(['name' => 'value']);
        $query2 = new Query(['name' => 'value', 'age' => '25']);

        Assert::false($query1->equals($query2));
        Assert::false($query2->equals($query1));
    }

    public function testEqualsWithArrayVsString(): void
    {
        $query1 = new Query(['tags' => ['php', 'test']]);
        $query2 = new Query(['tags' => 'php']);

        Assert::false($query1->equals($query2));
        Assert::false($query2->equals($query1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $query = new Query(['name' => 'value']);
        $other = 'not a query';

        Assert::false($query->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::false($query->equals(null));
    }

    public function testEqualsWithEmptyQueries(): void
    {
        $query1 = new Query();
        $query2 = new Query();

        Assert::true($query1->equals($query2));
        Assert::true($query2->equals($query1));
    }

    public function testEqualsWithEmptyVsNonEmptyQuery(): void
    {
        $query1 = new Query();
        $query2 = new Query(['name' => 'value']);

        Assert::false($query1->equals($query2));
        Assert::false($query2->equals($query1));
    }

    public function testImplementsQueryInterface(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::instanceOf($query, QueryInterface::class);
    }

    public function testImplementsIteratorAggregate(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::instanceOf($query, \IteratorAggregate::class);
    }

    public function testImplementsCountable(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::instanceOf($query, \Countable::class);
    }

    public function testUrlEncodeParameters(): void
    {
        $query = new Query(['user name' => 'user@domain.com']);

        Assert::same((string) $query, 'user%20name=user%40domain.com');
        Assert::same($query->toString(), 'user%20name=user%40domain.com');
    }

    public function testUrlEncodeSpecialCharacters(): void
    {
        $query = new Query(['param/name' => 'value?test']);

        Assert::same((string) $query, 'param%2Fname=value%3Ftest');
        Assert::same($query->toString(), 'param%2Fname=value%3Ftest');
    }

    public function testUrlEncodeUnicodeCharacters(): void
    {
        $query = new Query(['пользователь' => 'résumé']);

        Assert::same((string) $query, '%D0%BF%D0%BE%D0%BB%D1%8C%D0%B7%D0%BE%D0%B2%D0%B0%D1%82%D0%B5%D0%BB%D1%8C=r%C3%A9sum%C3%A9');
        Assert::same($query->toString(), '%D0%BF%D0%BE%D0%BB%D1%8C%D0%B7%D0%BE%D0%B2%D0%B0%D1%82%D0%B5%D0%BB%D1%8C=r%C3%A9sum%C3%A9');
    }

    public function testUrlEncodeEmoji(): void
    {
        $query = new Query(['user😀name' => 'pass😀word']);

        Assert::same((string) $query, 'user%F0%9F%98%80name=pass%F0%9F%98%80word');
        Assert::same($query->toString(), 'user%F0%9F%98%80name=pass%F0%9F%98%80word');
    }

    public function testUrlEncodeArrayParameters(): void
    {
        $query = new Query(['tags' => ['php test', 'unit test']]);

        Assert::same((string) $query, 'tags%5B0%5D=php%20test&tags%5B1%5D=unit%20test');
        Assert::same($query->toString(), 'tags%5B0%5D=php%20test&tags%5B1%5D=unit%20test');
    }

    public function testUrlEncodeMixedParameters(): void
    {
        $query = new Query([
            'name' => 'value',
            'tags' => ['php', 'test'],
            'user name' => 'user@domain.com',
        ]);

        $result = (string) $query;
        Assert::string($result)
            ->contains('name=value')
            ->contains('tags%5B0%5D=php')
            ->contains('tags%5B1%5D=test')
            ->contains('user%20name=user%40domain.com');
    }

    public function testEdgeCaseEmptyKey(): void
    {
        $query = new Query(['' => 'value']);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, '=value');
        Assert::same($query->toString(), '=value');
        Assert::true($query->has(''));
        Assert::same($query->get(''), 'value');
    }

    public function testEdgeCaseEmptyValue(): void
    {
        $query = new Query(['name' => '']);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, 'name=');
        Assert::same($query->toString(), 'name=');
        Assert::true($query->has('name'));
        Assert::same($query->get('name'), '');
    }

    public function testEdgeCaseEmptyKeyAndValue(): void
    {
        $query = new Query(['' => '']);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, '=');
        Assert::same($query->toString(), '=');
        Assert::true($query->has(''));
        Assert::same($query->get(''), '');
    }

    public function testEdgeCaseNumericKeys(): void
    {
        $query = new Query(['123' => 'value', '456' => 'test']);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, '123=value&456=test');
        Assert::same($query->toString(), '123=value&456=test');
        Assert::true($query->has('123'));
        Assert::true($query->has('456'));
        Assert::same($query->get('123'), 'value');
        Assert::same($query->get('456'), 'test');
    }

    public function testEdgeCaseNumericValues(): void
    {
        $query = new Query(['count' => '0', 'limit' => '100']);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, 'count=0&limit=100');
        Assert::same($query->toString(), 'count=0&limit=100');
        Assert::same($query->getAsInt('count'), 0);
        Assert::same($query->getAsInt('limit'), 100);
    }

    public function testEdgeCaseSpecialCharactersInKeys(): void
    {
        $query = new Query(['user-name' => 'value', 'user_name' => 'test']);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, 'user-name=value&user_name=test');
        Assert::same($query->toString(), 'user-name=value&user_name=test');
        Assert::true($query->has('user-name'));
        Assert::true($query->has('user_name'));
    }

    public function testEdgeCaseSpecialCharactersInValues(): void
    {
        $query = new Query(['name' => 'user-name', 'email' => 'user@domain.com']);

        Assert::same($query->count(), 2);
        Assert::same((string) $query, 'name=user-name&email=user%40domain.com');
        Assert::same($query->toString(), 'name=user-name&email=user%40domain.com');
    }

    public function testEdgeCaseArrayWithEmptyValues(): void
    {
        $query = new Query(['tags' => ['', 'php', '']]);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, 'tags%5B0%5D=&tags%5B1%5D=php&tags%5B2%5D=');
        Assert::same($query->toString(), 'tags%5B0%5D=&tags%5B1%5D=php&tags%5B2%5D=');
        Assert::same($query->getAsArray('tags'), ['', 'php', '']);
    }

    public function testEdgeCaseArrayWithMixedTypes(): void
    {
        $query = new Query(['data' => ['string', '123', '']]);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, 'data%5B0%5D=string&data%5B1%5D=123&data%5B2%5D=');
        Assert::same($query->toString(), 'data%5B0%5D=string&data%5B1%5D=123&data%5B2%5D=');
        Assert::same($query->getAsArray('data'), ['string', '123', '']);
    }

    public function testEdgeCaseVeryLongKey(): void
    {
        $longKey = \str_repeat('a', 1000);
        $query = new Query([$longKey => 'value']);

        Assert::same($query->count(), 1);
        Assert::true($query->has($longKey));
        Assert::same($query->get($longKey), 'value');
    }

    public function testEdgeCaseVeryLongValue(): void
    {
        $longValue = \str_repeat('a', 1000);
        $query = new Query(['key' => $longValue]);

        Assert::same($query->count(), 1);
        Assert::true($query->has('key'));
        Assert::same($query->get('key'), $longValue);
    }

    public function testEdgeCaseNullByteInKey(): void
    {
        $query = new Query(["key\0" => 'value']);

        Assert::same($query->count(), 1);
        Assert::true($query->has("key\0"));
        Assert::same($query->get("key\0"), 'value');
    }

    public function testEdgeCaseNullByteInValue(): void
    {
        $query = new Query(['key' => "value\0"]);

        Assert::same($query->count(), 1);
        Assert::true($query->has('key'));
        Assert::same($query->get('key'), "value\0");
    }

    public function testEdgeCaseControlCharacters(): void
    {
        $query = new Query(['key' => "value\x00\x01\x02"]);

        Assert::same($query->count(), 1);
        Assert::true($query->has('key'));
        Assert::same($query->get('key'), "value\x00\x01\x02");
    }

    public function testPropertiesAreReadonly(): void
    {
        $query = new Query(['name' => 'value']);

        Assert::same($query->count(), 1);
        Assert::same((string) $query, 'name=value');
    }
}
