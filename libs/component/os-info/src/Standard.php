<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Exception\InvalidStandardException;
use Boson\Component\OsInfo\Standard\StandardImpl;

require_once __DIR__ . '/Standard/constants.php';

/**
 * Implements enum-like structure representing predefined operating
 * system standards.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Standard implements StandardInterface
{
    use StandardImpl;

    /**
     * Creates the custom standard, the predefined one
     * is provided by the {@see Standard::of()}.
     *
     * ```
     * new Standard('XSI');   // OK
     * new Standard('POSIX'); // InvalidStandardException
     * ```
     *
     * @throws InvalidStandardException in case of the name is empty
     *         or the name of a predefined standard is passed
     */
    public function __construct(string $name, ?StandardInterface $parent = null)
    {
        if ($name === '') {
            throw InvalidStandardException::becauseNameIsEmpty();
        }

        if (self::tryFrom($name) !== null) {
            throw InvalidStandardException::becauseNameIsBuiltIn($name);
        }

        $this->name = $name;
        $this->parent = $parent;
    }

    /**
     * POSIX operating system standard.
     *
     * @link https://posix.opengroup.org/
     * @link https://standards.ieee.org/ieee/1003.1/7700/
     * @link https://www.iso.org/standard/50516.html
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StandardInterface Posix = Standard\POSIX;

    /**
     * @var non-empty-array<non-empty-lowercase-string, StandardInterface>
     */
    private const array CASES = [
        'posix' => self::Posix,
    ];

    /**
     * Translates a string value into the corresponding {@see Standard} case,
     * if any. If there is no matching case defined, it will return {@see null}.
     *
     * @api
     */
    public static function tryFrom(string $value): ?StandardInterface
    {
        return self::CASES[\strtolower($value)] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Standard}
     * case, if any. If there is no matching case defined,
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): StandardInterface
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Return a packed {@see array} of all cases in an enumeration,
     * in order of declaration.
     *
     * @api
     *
     * @return non-empty-list<StandardInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the name belongs to a predefined standard.
     *
     * ```
     * Standard::isBuiltin('posix'); // true
     * Standard::isBuiltin('XSI');   // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $standard): bool
    {
        return self::tryFrom($standard) !== null;
    }

    /**
     * Returns the standard by its name: The predefined one in case
     * of the name is known, the custom one otherwise.
     *
     * ```
     * Standard::of('posix'); // Standard::Posix
     * Standard::of('XSI');   // custom "XSI" standard
     * ```
     *
     * The same custom standard is returned for the same name.
     *
     * @api
     *
     * @throws InvalidStandardException in case of the name is empty
     */
    public static function of(\Stringable|string $standard): StandardInterface
    {
        if ($standard instanceof StandardInterface) {
            return $standard;
        }

        /**
         * The set of the created (and still referenced) standards. The entry
         * is removed right after the standard is no longer referenced.
         *
         * Note: A readonly class cannot declare static properties,
         *       so the set is stored in a static variable.
         *
         * Note: The value must not be the standard itself, otherwise the
         *       entry refers to its own key and keeps it alive until
         *       the cycle collection.
         *
         * @var \WeakMap<self, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $standard;
        $known = self::tryFrom($name);

        if ($known !== null) {
            return $known;
        }

        foreach ($created as $existing => $_) {
            if (\strcasecmp($existing->name, $name) === 0) {
                return $existing;
            }
        }

        $created[$existing = new self($name)] = true;

        return $existing;
    }
}
