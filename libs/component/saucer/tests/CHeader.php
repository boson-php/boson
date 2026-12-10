<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\SaucerInterface;
use FFI\CType;

/**
 * Introspects the C header embedded in the {@see \Boson\Component\Saucer\Saucer}
 * without loading the native library.
 *
 * Function prototypes cannot be declared without the library (their symbols
 * are resolved on declaration), so each of them is declared as a typedef of
 * the function pointer, which FFI describes with {@see CType}.
 */
final class CHeader
{
    private const string FUNCTION_TYPE_PREFIX = '__test_fn_';

    private static ?\FFI $ffi = null;

    /**
     * @var array<non-empty-string, int>|null
     */
    private static ?array $enums = null;

    /**
     * @var array<non-empty-string, CType>|null
     */
    private static ?array $functions = null;

    /**
     * Values of the C enum constants.
     *
     * @return array<non-empty-string, int>
     */
    public static function enums(): array
    {
        if (self::$enums !== null) {
            return self::$enums;
        }

        $ffi = self::ffi();
        $result = [];

        foreach (self::declarations() as $declaration) {
            if (\preg_match('/^typedef\s+enum\s+\w+\s*\{(.*)}/s', $declaration, $body) !== 1) {
                continue;
            }

            \preg_match_all('/^\s*([A-Z][A-Z0-9_]*)\s*(?:=|,|$)/m', $body[1], $names);

            foreach ($names[1] as $name) {
                /** @var int */
                $result[$name] = $ffi->$name;
            }
        }

        return self::$enums = $result;
    }

    /**
     * Types of the C functions.
     *
     * @return array<non-empty-string, CType>
     */
    public static function functions(): array
    {
        if (self::$functions !== null) {
            return self::$functions;
        }

        $ffi = self::ffi();
        $result = [];

        foreach (\array_keys(self::prototypes()) as $name) {
            $result[$name] = $ffi->type(self::FUNCTION_TYPE_PREFIX . $name)
                ->getPointerType();
        }

        return self::$functions = $result;
    }

    private static function ffi(): \FFI
    {
        if (self::$ffi !== null) {
            return self::$ffi;
        }

        $code = [];

        foreach (self::declarations() as $declaration) {
            if (\str_starts_with($declaration, 'typedef')) {
                $code[] = $declaration . ';';
            }
        }

        foreach (self::prototypes() as $name => [$return, $parameters]) {
            $code[] = \sprintf('typedef %s (*%s%s)(%s);', $return, self::FUNCTION_TYPE_PREFIX, $name, $parameters);
        }

        return self::$ffi = \FFI::cdef(\implode("\n", $code));
    }

    /**
     * @return array<non-empty-string, array{string, string}>
     */
    private static function prototypes(): array
    {
        $result = [];

        foreach (self::declarations() as $declaration) {
            if (\str_starts_with($declaration, 'typedef')) {
                continue;
            }

            if (\preg_match('/^(.*?)\b((?:boson|saucer)_\w+)\s*\((.*)\)$/s', $declaration, $matches) !== 1) {
                throw new \LogicException(\sprintf('Unrecognized declaration "%s"', $declaration));
            }

            $result[$matches[2]] = [$matches[1], $matches[3]];
        }

        return $result;
    }

    /**
     * @return list<non-empty-string>
     */
    private static function declarations(): array
    {
        $file = \dirname((string) new \ReflectionClass(SaucerInterface::class)->getFileName()) . '/Saucer.php';
        $source = (string) \file_get_contents($file);
        $header = \substr($source, (int) \strpos($source, '__halt_compiler();') + \strlen('__halt_compiler();'));

        // Remove comments
        $header = (string) \preg_replace('~//[^\n]*~', '', $header);

        $result = [];

        foreach (\explode(';', $header) as $declaration) {
            $declaration = \trim($declaration);

            if ($declaration !== '') {
                $result[] = $declaration;
            }
        }

        return $result;
    }
}
