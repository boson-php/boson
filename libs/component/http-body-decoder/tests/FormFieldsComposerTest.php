<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\Exception\ParsingException;
use Boson\Component\Http\Body\FormFieldsComposer;
use Composer\Autoload\ClassLoader;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class FormFieldsComposerTest
{
    /**
     * @param list<array{string, string}> $fields
     * @param array<array-key, mixed> $expected
     */
    #[DataProvider('fields')]
    public function testCompose(array $fields, array $expected): void
    {
        Assert::same(new FormFieldsComposer()->composeFromFields($fields), $expected);
    }

    /**
     * @return iterable<non-empty-string, array{list<array{string, string}>, array<array-key, mixed>}>
     */
    public static function fields(): iterable
    {
        yield 'no fields' => [[], []];
        yield 'one field' => [[['a', '1']], ['a' => '1']];
        yield 'several fields' => [[['a', '1'], ['b', '2']], ['a' => '1', 'b' => '2']];
        yield 'empty value' => [[['a', '']], ['a' => '']];
        yield 'repeated name' => [[['a', '1'], ['b', '2'], ['a', '3']], ['a' => '3', 'b' => '2']];
        yield 'numeric name' => [[['5', 'five']], [5 => 'five']];
        yield 'nested' => [[['user[name]', 'John'], ['user[age]', '30']], ['user' => ['name' => 'John', 'age' => '30']]];
        yield 'deeply nested' => [[['a[b][c]', '1']], ['a' => ['b' => ['c' => '1']]]];
        yield 'list' => [[['a[]', '1'], ['b', 'x'], ['a[]', '2']], ['a' => ['1', '2'], 'b' => 'x']];
        yield 'explicit indexes' => [[['a[5]', '1'], ['a[]', '2'], ['a[5]', '3']], ['a' => [5 => '3', 6 => '2']]];
        yield 'list of maps' => [[['a[][x]', '1'], ['a[][x]', '2']], ['a' => [['x' => '1'], ['x' => '2']]]];
        yield 'value replaced by a list' => [[['a', '1'], ['a[]', '2']], ['a' => ['2']]];
        yield 'dot and space in the name' => [[['a.b c', '1']], ['a_b_c' => '1']];
        yield 'unclosed bracket' => [[['a[', '1']], ['a_' => '1']];
        yield 'text after the bracket' => [[['a[b]c', '1']], ['a' => ['b' => '1']]];
        yield 'special characters in the name' => [[['a&b=c;d%20', '1']], ['a&b=c;d%20' => '1']];
        yield 'empty name' => [[['', '1'], ['a', '2']], ['a' => '2']];
        yield 'name of whitespaces' => [[['  ', '1'], ['a', '2']], ['a' => '2']];
        yield 'value is kept as is' => [[['a', "\0\xFF&=%20+;[]\r\n"]], ['a' => "\0\xFF&=%20+;[]\r\n"]];
        yield 'value that looks like an index' => [[['a', '1'], ['b', '0']], ['a' => '1', 'b' => '0']];
    }

    public function testMaxNumberOfFieldsIsAllowed(): void
    {
        $fields = self::createFields((int) \ini_get('max_input_vars'));

        $result = new FormFieldsComposer()->composeFromFields($fields);

        Assert::count($result, \count($fields));
        Assert::same($result['f0'], '0');
        Assert::same($result['f' . (\count($fields) - 1)], (string) (\count($fields) - 1));
    }

    /**
     * Regression: The fields above the limit were lost silently.
     */
    public function testTooManyFieldsAreRejected(): never
    {
        $limit = (int) \ini_get('max_input_vars');

        Expect::exception(ParsingException::class)
            ->withMessage(\sprintf('Request body exceeds available %d fields', $limit))
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_FIELDS);

        new FormFieldsComposer()->composeFromFields(self::createFields($limit + 1));
    }

    /**
     * Regression: A field without a name was counted, so a form
     * with the allowed number of fields was rejected.
     */
    public function testFieldsWithoutNameAreNotCounted(): void
    {
        $fields = self::createFields((int) \ini_get('max_input_vars'));

        $result = new FormFieldsComposer()
            ->composeFromFields([['', 'x'], ...$fields, ['', 'y'], ['', 'z']]);

        Assert::count($result, \count($fields));
    }

    /**
     * The fields after the limit are not even requested,
     * so an unlimited sequence of them cannot exhaust the memory.
     */
    public function testFieldsAfterTheLimitAreNotRead(): never
    {
        $limit = (int) \ini_get('max_input_vars');

        $fields = (static function () use ($limit): \Generator {
            yield from self::createFields($limit + 1);

            Assert::fail('The field after the limit must not be read');
        })();

        Expect::exception(ParsingException::class)
            ->withCode(ParsingException::ERROR_CODE_TOO_MANY_FIELDS);

        new FormFieldsComposer()->composeFromFields($fields);
    }

    public function testFieldsAreAcceptedAsIterator(): void
    {
        $fields = new \ArrayIterator(['x' => ['a[]', '1'], 'y' => ['a[]', '2']]);

        Assert::same(new FormFieldsComposer()->composeFromFields($fields), ['a' => ['1', '2']]);
    }

    public function testMaxNestingOfFieldIsAllowed(): void
    {
        $limit = (int) \ini_get('max_input_nesting_level');

        $fields = new FormFieldsComposer()
            ->composeFromFields([['a' . \str_repeat('[x]', $limit), '1'], ['b', '2']]);

        Assert::same(\array_keys($fields), ['a', 'b']);
    }

    /**
     * Regression: A too deep field was lost along with the fields
     * of the same name, with a warning or without it.
     */
    public function testTooDeepFieldIsRejected(): never
    {
        $limit = (int) \ini_get('max_input_nesting_level');

        Expect::exception(ParsingException::class)
            ->withMessage(\sprintf('A field of the request body is nested deeper than available %d levels', $limit))
            ->withCode(ParsingException::ERROR_CODE_TOO_DEEP_FIELD);

        new FormFieldsComposer()
            ->composeFromFields([['a[ok]', '1'], ['a' . \str_repeat('[x]', $limit + 1), '2']]);
    }

    /**
     * Regression: Each byte of a name was kept as an element
     * of an array while the name was encoded.
     */
    public function testLongNameIsNotSplitIntoArray(): void
    {
        $size = 1024 * 1024;
        $fields = [[\str_repeat('a', $size), '1']];

        \memory_reset_peak_usage();

        $before = \memory_get_usage();
        $result = new FormFieldsComposer()->composeFromFields($fields);

        Assert::same(\array_keys($result), [\str_repeat('a', $size)]);
        Assert::true(\memory_get_peak_usage() - $before < 16 * $size);
    }

    /**
     * Regression: All the fields were composed into the single one
     * in case of the names are not separated by the "&".
     */
    #[DataSet(['&'], 'ampersand')]
    #[DataSet([';'], 'semicolon')]
    #[DataSet([';&'], 'semicolon and ampersand')]
    #[DataSet(['x'], 'letter')]
    #[DataSet(['-'], 'character that is not encoded in a URL')]
    #[DataSet([''], 'empty')]
    public function testFieldsAreComposedWithAnySeparator(string $separator): void
    {
        $process = \proc_open(
            command: [
                \PHP_BINARY,
                '-d',
                'arg_separator.input=' . $separator,
                __DIR__ . '/Fixture/compose-fields.php',
                \dirname((string) new \ReflectionClass(ClassLoader::class)->getFileName(), 2) . '/autoload.php',
            ],
            descriptor_spec: [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            pipes: $pipes,
        );

        if ($process === false) {
            Assert::fail('Could not start the PHP process');
        }

        $output = \stream_get_contents($pipes[1]);
        $errors = \stream_get_contents($pipes[2]);

        \proc_close($process);

        Assert::same($errors, '');
        Assert::same($output, '{"extra":{"box":"a&b;c"},"tags":["x","y"],"a&b;c-d":"1"}');
    }

    /**
     * @param int<0, max> $count
     *
     * @return list<array{string, string}>
     */
    private static function createFields(int $count): array
    {
        $fields = [];

        for ($index = 0; $index < $count; ++$index) {
            $fields[] = ['f' . $index, (string) $index];
        }

        return $fields;
    }
}
