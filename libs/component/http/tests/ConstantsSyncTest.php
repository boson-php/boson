<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\Method;
use Boson\Component\Http\Component\Protocol;
use Boson\Component\Http\Component\StatusCode;
use Boson\Component\Http\Component\StatusCode\StatusCodeCategory;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\Component\ProtocolInterface;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Each predefined method, protocol and status code is declared in several places:
 * The define() call, the class constant, the list of the cases, the stub
 * of the static analysis and the IDE metadata, so they must not diverge.
 */
#[Test]
final class ConstantsSyncTest
{
    private const string STUB = __DIR__ . '/../resources/stubs/constants.stub';

    private const string META = __DIR__ . '/../resources/.phpstorm.meta.php';

    public function testStatusCodeConstantsAreCases(): void
    {
        Assert::same(self::constants(StatusCode::class, StatusCodeInterface::class), StatusCode::cases());
    }

    public function testMethodConstantsAreCases(): void
    {
        Assert::same(self::constants(Method::class, MethodInterface::class), Method::cases());
    }

    public function testStatusCodeStubMatchesCases(): void
    {
        \preg_match_all("/new HttpStatusCode\((\d+), '((?:[^'\\\\]|\\\\.)*)'\)/", self::read(self::STUB), $matches, \PREG_SET_ORDER);

        $expected = [];

        foreach (StatusCode::cases() as $case) {
            $expected[] = [$case->code, $case->reason];
        }

        $actual = \array_map(static fn(array $match): array => [(int) $match[1], \stripslashes($match[2])], $matches);

        Assert::same($actual, $expected);
    }

    public function testMethodStubMatchesCases(): void
    {
        \preg_match_all("/new HttpMethod\('([A-Z]+)', (true|false), (true|false)\)/", self::read(self::STUB), $matches, \PREG_SET_ORDER);

        $expected = [];

        foreach (Method::cases() as $case) {
            $expected[] = [$case->name, $case->isIdempotent, $case->isSafe];
        }

        $actual = \array_map(static fn(array $match): array => [$match[1], $match[2] === 'true', $match[3] === 'true'], $matches);

        Assert::same($actual, $expected);
    }

    /**
     * An alias is a constant of an already declared case,
     * so it does not add a case.
     */
    public function testProtocolConstantsAreCases(): void
    {
        $constants = [];

        foreach (self::constants(Protocol::class, ProtocolInterface::class) as $constant) {
            if (!\in_array($constant, $constants, true)) {
                $constants[] = $constant;
            }
        }

        Assert::same($constants, Protocol::cases());
    }

    public function testProtocolAliases(): void
    {
        Assert::same(Protocol::Http2, Protocol::Http20);
        Assert::same(Protocol::Http3, Protocol::Http30);
    }

    public function testProtocolStubMatchesCases(): void
    {
        \preg_match_all("/new HttpProtocol\('([^']+)'\)/", self::read(self::STUB), $matches);

        $expected = \array_map(static fn(ProtocolInterface $case): ?string => $case->version, Protocol::cases());

        Assert::same($matches[1], $expected);
    }

    public function testStatusCodeCategoryConstantsAreCases(): void
    {
        Assert::same(self::constants(StatusCodeCategory::class, StatusCodeCategoryInterface::class), StatusCodeCategory::cases());
    }

    public function testStatusCodeCategoryStubMatchesCases(): void
    {
        \preg_match_all("/new HttpStatusCodeCategory\('([^']+)', (true|false|null)\)/", self::read(self::STUB), $matches, \PREG_SET_ORDER);

        $expected = [];

        foreach (StatusCodeCategory::cases() as $case) {
            $expected[] = [$case->name, \json_encode($case->isError)];
        }

        $actual = \array_map(static fn(array $match): array => [$match[1], $match[2]], $matches);

        Assert::same($actual, $expected);
    }

    public function testStatusCodeMetadataMatchesCases(): void
    {
        \preg_match("/registerArgumentsSet\('boson_http_status_code',([^)]+)\)/", self::read(self::META), $match);

        \preg_match_all('/\d+/', $match[1] ?? '', $codes);

        $expected = \array_map(static fn(StatusCodeInterface $case): int => $case->code, StatusCode::cases());

        Assert::same(\array_map(\intval(...), $codes[0]), $expected);
    }

    public function testMethodMetadataMatchesCases(): void
    {
        \preg_match("/registerArgumentsSet\('boson_http_method',([^)]+)\)/", self::read(self::META), $match);

        \preg_match_all("/'([A-Z]+)'/", $match[1] ?? '', $names);

        $expected = \array_map(static fn(MethodInterface $case): string => $case->name, Method::cases());

        Assert::same($names[1], $expected);
    }

    /**
     * @param class-string $class
     * @param class-string $type
     *
     * @return list<object>
     */
    private static function constants(string $class, string $type): array
    {
        $result = [];

        foreach (new \ReflectionClass($class)->getReflectionConstants(\ReflectionClassConstant::IS_PUBLIC) as $constant) {
            $value = $constant->getValue();

            if ($value instanceof $type) {
                $result[] = $value;
            }
        }

        return $result;
    }

    private static function read(string $pathname): string
    {
        $contents = \file_get_contents($pathname);

        if ($contents === false) {
            Assert::fail(\sprintf('Could not read the %s', $pathname));
        }

        return $contents;
    }
}
