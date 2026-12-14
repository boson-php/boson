<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\HeadersMap;
use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class HeadersMapTest
{
    public function testCreateEmpty(): void
    {
        $headers = new HeadersMap();

        Assert::count($headers, 0);
        Assert::same($headers->toArray(), []);
        Assert::false($headers->has('Content-Type'));
    }

    public function testCreateFromArray(): void
    {
        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom-Header' => ['value1', 'value2'],
        ]);

        Assert::same($headers->toArray(), [
            'content-type' => ['application/json'],
            'x-custom-header' => ['value1', 'value2'],
        ]);
    }

    /**
     * The names differing only in case (like the keys of a generator,
     * or the pairs of another headers list) are the same header.
     */
    public function testDuplicateNamesAreMerged(): void
    {
        $lines = (static function (): \Generator {
            yield 'X-Custom' => 'first';
            yield 'x-custom' => ['second', 'third'];
        })();

        Assert::same(new HeadersMap($lines)->all('X-Custom'), ['first', 'second', 'third']);
    }

    /**
     * The iteration over the headers provides the same name once per each
     * of its values, so another headers list is merged back.
     */
    public function testCreateFromAnotherHeaders(): void
    {
        $original = new HeadersMap(['Set-Cookie' => ['a=1', 'b=2']]);

        Assert::same(new HeadersMap($original)->toArray(), $original->toArray());
    }

    public function testFromReturnsSameInstance(): void
    {
        $headers = new HeadersMap(['X-Custom' => 'value']);

        Assert::same(HeadersMap::from($headers), $headers);
    }

    public function testFirstHeader(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['value1', 'value2'],
            'X-Empty' => '',
        ]);

        Assert::same($headers->first('X-Custom'), 'value1');
        Assert::same($headers->first('X-Empty', 'default'), '');
        Assert::null($headers->first('Non-Existent'));
        Assert::same($headers->first('Non-Existent', 'default'), 'default');
    }

    public function testAllHeaders(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::same($headers->all('X-Custom'), ['value1', 'value2']);
        Assert::same($headers->all('Non-Existent'), []);
    }

    /**
     * The name is case-insensitive, while the value is case-sensitive.
     */
    public function testContainsHeader(): void
    {
        $headers = new HeadersMap([
            'X-Custom' => ['Value1', 'value2'],
        ]);

        Assert::true($headers->contains('X-Custom', 'Value1'));
        Assert::true($headers->contains('x-custom', 'value2'));
        Assert::false($headers->contains('X-Custom', 'value1'));
        Assert::false($headers->contains('X-Custom', 'value3'));
        Assert::false($headers->contains('Non-Existent', 'value'));
    }

    /**
     * The same header name is provided once per each of its values.
     */
    public function testHeadersIteration(): void
    {
        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom' => ['value1', 'value2'],
        ]);

        $actual = [];

        foreach ($headers as $name => $value) {
            $actual[] = [$name, $value];
        }

        Assert::same($actual, [
            ['content-type', 'application/json'],
            ['x-custom', 'value1'],
            ['x-custom', 'value2'],
        ]);
    }

    /**
     * The count is the number of the values, i.e. the number
     * of the pairs provided by the iteration.
     */
    public function testHeadersCount(): void
    {
        $headers = new HeadersMap([
            'Content-Type' => 'application/json',
            'X-Custom' => ['value1', 'value2'],
        ]);

        Assert::count($headers, 3);
        Assert::same(\iterator_count($headers), 3);
    }

    public function testHeaderNameIsCaseInsensitive(): void
    {
        $headers = new HeadersMap([
            'CONTENT-TYPE' => 'application/json',
        ]);

        Assert::true($headers->has('content-type'));
        Assert::true($headers->has('Content-Type'));
        Assert::same($headers->first('CoNtEnT-tYpE'), 'application/json');
    }

    /**
     * The leading and trailing whitespaces are not part of the value.
     */
    public function testHeaderValueIsTrimmed(): void
    {
        $headers = new HeadersMap(['X-Custom' => " \t value \t "]);

        Assert::same($headers->first('x-custom'), 'value');
    }

    /**
     * PHP casts the integer-like array keys to an int.
     */
    public function testIntegerLikeHeaderNameIsSupported(): void
    {
        $headers = new HeadersMap(['123' => 'value']);

        Assert::same($headers->toArray(), [123 => ['value']]);
        Assert::same($headers->first('123'), 'value');
        Assert::same(\iterator_to_array($headers), ['123' => 'value']);
    }

    /**
     * The sequential indexes are valid header names, while such an array
     * is a list of the values passed instead of the map by mistake.
     */
    #[DataSet([['text/html']], 'single value')]
    #[DataSet([['text/html', 'application/json']], 'several values')]
    #[DataSet([[['a=1', 'b=2']]], 'nested list')]
    public function testListOfValuesIsRejected(array $headers): never
    {
        Expect::exception(InvalidHeadersException::class)
            ->withMessageContaining('list');

        new HeadersMap($headers);
    }

    /**
     * An invalid header name is never defined, so the checks
     * return {@see false} instead of throwing an exception.
     */
    #[DataSet([''], 'empty')]
    #[DataSet(['X Custom'], 'space')]
    #[DataSet(["X-Custom\r\n"], 'line break')]
    #[DataSet(['X-Custom:'], 'colon')]
    public function testInvalidHeaderNameIsNeverDefined(string $name): void
    {
        $headers = new HeadersMap(['X-Custom' => 'value']);

        Assert::false($headers->has($name));
        Assert::false($headers->contains($name, 'value'));
        Assert::same($headers->withoutHeader($name), $headers);
    }

    #[DataSet([''], 'empty')]
    #[DataSet(['X Custom'], 'space')]
    public function testInvalidHeaderNameIsRejectedByFirst(string $name): never
    {
        Expect::exception(InvalidHeaderNameException::class);

        new HeadersMap()->first($name);
    }

    #[DataSet([''], 'empty')]
    #[DataSet(['X Custom'], 'space')]
    public function testInvalidHeaderNameIsRejectedByAll(string $name): never
    {
        Expect::exception(InvalidHeaderNameException::class);

        new HeadersMap()->all($name);
    }

    #[DataSet([['' => 'value']], 'empty')]
    #[DataSet([['X Custom' => 'value']], 'space')]
    public function testInvalidHeaderNameIsRejected(array $headers): never
    {
        Expect::exception(InvalidHeaderNameException::class);

        new HeadersMap($headers);
    }

    /**
     * The CR and LF characters allow to inject another header.
     */
    #[DataSet([['X-Custom' => "value\r\nX-Injected: value"]], 'line break')]
    #[DataSet([['X-Custom' => "value\0"]], 'nul')]
    #[DataSet([['X-Custom' => 4.2]], 'float')]
    #[DataSet([['X-Custom' => ['value', null]]], 'null in list')]
    public function testInvalidHeaderValueIsRejected(array $headers): never
    {
        Expect::exception(InvalidHeaderValueException::class);

        new HeadersMap($headers);
    }

    /**
     * The value may be a secret (like the token of the "Authorization"
     * header), so it does not get into the text of the exception.
     */
    public function testInvalidHeaderValueIsNotPrinted(): void
    {
        try {
            new HeadersMap(['Authorization' => "Bearer SECRET-TOKEN\n"]);
        } catch (InvalidHeaderValueException $e) {
            Assert::string($e->getMessage())->contains('authorization');
            Assert::false(\str_contains($e->getMessage(), 'SECRET-TOKEN'));

            return;
        }

        Assert::fail('InvalidHeaderValueException is not thrown');
    }

    /**
     * The control characters of the invalid name (like the terminal
     * escape sequences) do not get into the logs as is.
     */
    public function testInvalidHeaderNameIsEscaped(): void
    {
        try {
            new HeadersMap()->all("X-\x1b[31mRed");
        } catch (InvalidHeaderNameException $e) {
            Assert::false(\str_contains($e->getMessage(), "\x1b"));
            Assert::string($e->getMessage())->contains('X-\\033[31mRed');

            return;
        }

        Assert::fail('InvalidHeaderNameException is not thrown');
    }

    /**
     * The numeric headers (like the "Content-Length") are integers.
     */
    public function testIntegerValueIsAccepted(): void
    {
        $headers = new HeadersMap(['Content-Length' => 42, 'X-List' => [1, '2']])
            ->withAddedHeader('Age', 3600);

        Assert::same($headers->toArray(), [
            'content-length' => ['42'],
            'x-list' => ['1', '2'],
            'age' => ['3600'],
        ]);
    }

    /**
     * The header without values is not defined.
     */
    public function testHeaderWithoutValuesIsNotDefined(): void
    {
        $headers = new HeadersMap(['X-Empty' => [], 'X-Custom' => 'value']);

        Assert::false($headers->has('x-empty'));
        Assert::same($headers->toArray(), ['x-custom' => ['value']]);
        Assert::false($headers->withHeader('X-Custom', [])->has('x-custom'));
    }

    public function testWithMethodsReturnModifiedCopy(): void
    {
        $original = new HeadersMap(['X-Custom' => 'value']);

        $added = $original->withAddedHeader('X-Custom', 'other');
        $replaced = $original->withHeader('X-Custom', ['replaced']);
        $removed = $original->withoutHeader('X-Custom');

        Assert::same($original->all('x-custom'), ['value']);
        Assert::same($added->all('x-custom'), ['value', 'other']);
        Assert::same($replaced->all('x-custom'), ['replaced']);
        Assert::false($removed->has('x-custom'));
    }

    public function testWithoutMissingHeaderReturnsSameInstance(): void
    {
        $headers = new HeadersMap(['X-Custom' => 'value']);

        Assert::same($headers->withoutHeader('X-Other'), $headers);
    }

    public function testWithMethodsValidateHeader(): never
    {
        Expect::exception(InvalidHeaderValueException::class);

        new HeadersMap()->withHeader('X-Custom', "value\r\n");
    }
}
