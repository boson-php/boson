<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\SaucerInterface;
use FFI\CType;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

/**
 * Checks that the {@see SaucerInterface} methods match the C functions
 * of the header, so that the native PHP types never reject a value
 * returned by FFI and never accept a value FFI cannot pass.
 */
#[Test]
final class SignaturesTest
{
    /**
     * Methods of the {@see \FFI} instance, which are not C functions.
     *
     * @var list<non-empty-string>
     */
    private const array FFI_METHODS = ['new', 'cast'];

    /**
     * @return iterable<non-empty-string, array{non-empty-string}>
     */
    public static function functions(): iterable
    {
        foreach (\array_keys(CHeader::functions()) as $name) {
            yield $name => [$name];
        }
    }

    public function testEveryFunctionHasMethod(): void
    {
        $methods = [];

        foreach (new \ReflectionClass(SaucerInterface::class)->getMethods() as $method) {
            $methods[] = $method->getName();
        }

        $functions = \array_keys(CHeader::functions());

        Assert::same(\array_values(\array_diff($functions, $methods)), []);
        Assert::same(\array_values(\array_diff($methods, $functions, self::FFI_METHODS)), []);
    }

    /**
     * @param non-empty-string $name
     */
    #[DataProvider('functions')]
    public function testParametersMatchFunction(string $name): void
    {
        $function = CHeader::functions()[$name];
        $parameters = new \ReflectionMethod(SaucerInterface::class, $name)->getParameters();

        Assert::same(\count($parameters), $function->getFuncParameterCount(), 'Number of parameters');

        foreach ($parameters as $i => $parameter) {
            $accepted = self::getAcceptedTypes($function->getFuncParameterType($i));
            $declared = self::getDeclaredTypes($parameter->getType());

            Assert::same(\array_values(\array_diff($declared, $accepted)), [], \sprintf(
                'Parameter $%s accepts types which FFI cannot pass as %s',
                $parameter->getName(),
                $function->getFuncParameterType($i)->getName(),
            ));
        }
    }

    /**
     * @param non-empty-string $name
     */
    #[DataProvider('functions')]
    public function testReturnTypeMatchesFunction(string $name): void
    {
        $function = CHeader::functions()[$name];
        $method = new \ReflectionMethod(SaucerInterface::class, $name);

        $returned = self::getReturnedType($function->getFuncReturnType());
        $declared = self::getDeclaredTypes($method->getReturnType());

        Assert::true(\in_array($returned, $declared, true), \sprintf(
            'Return type %s does not accept %s returned by FFI as %s',
            (string) $method->getReturnType(),
            $returned,
            $function->getFuncReturnType()->getName(),
        ));
    }

    /**
     * PHP type of the value FFI returns for the C type.
     */
    private static function getReturnedType(CType $type): string
    {
        $kind = $type->getKind();

        if ($kind === CType::TYPE_POINTER && self::isConstCharPointer($type)) {
            return 'string';
        }

        if ($kind === CType::TYPE_POINTER || $kind === CType::TYPE_STRUCT) {
            return 'FFI\CData';
        }

        return self::getScalarType($kind);
    }

    /**
     * PHP types of the values FFI can pass as the C type.
     *
     * @return list<string>
     */
    private static function getAcceptedTypes(CType $type): array
    {
        $kind = $type->getKind();

        if ($kind !== CType::TYPE_POINTER) {
            return [self::getScalarType($kind)];
        }

        $pointee = $type->getPointerType()->getKind();

        if ($pointee === CType::TYPE_FUNC) {
            return ['FFI\CData', 'callable'];
        }

        if ($pointee === CType::TYPE_CHAR) {
            return ['FFI\CData', 'string'];
        }

        return ['FFI\CData'];
    }

    private static function getScalarType(int $kind): string
    {
        return match ($kind) {
            CType::TYPE_VOID => 'void',
            CType::TYPE_BOOL => 'bool',
            CType::TYPE_FLOAT, CType::TYPE_DOUBLE => 'float',
            CType::TYPE_UINT8, CType::TYPE_SINT8,
            CType::TYPE_UINT16, CType::TYPE_SINT16,
            CType::TYPE_UINT32, CType::TYPE_SINT32,
            CType::TYPE_UINT64, CType::TYPE_SINT64,
            CType::TYPE_ENUM => 'int',
            default => throw new \LogicException(\sprintf('Unsupported C type kind %d', $kind)),
        };
    }

    private static function isConstCharPointer(CType $type): bool
    {
        $pointee = $type->getPointerType();

        if ($pointee->getKind() !== CType::TYPE_CHAR) {
            return false;
        }

        return (($type->getAttributes() | $pointee->getAttributes()) & CType::ATTR_CONST) !== 0;
    }

    /**
     * @return list<string>
     */
    private static function getDeclaredTypes(?\ReflectionType $type): array
    {
        $types = match (true) {
            $type instanceof \ReflectionNamedType => [$type],
            $type instanceof \ReflectionUnionType => $type->getTypes(),
            default => throw new \LogicException('Every type must be declared'),
        };

        $result = [];

        foreach ($types as $named) {
            if ($named instanceof \ReflectionNamedType && $named->getName() !== 'null') {
                $result[] = $named->getName();
            }
        }

        return $result;
    }
}
