<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Exception\InvalidFamilyException;
use Boson\Component\OsInfo\Family\Factory\DefaultFamilyFactory;
use Boson\Component\OsInfo\Family\FamilyImpl;

require_once __DIR__ . '/Family/constants.php';

/**
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Family implements FamilyInterface
{
    use FamilyImpl;

    /**
     * Creates the custom family, the predefined one
     * is provided by the {@see Family::of()}.
     *
     * ```
     * new Family('Haiku'); // OK
     * new Family('Linux'); // InvalidFamilyException
     * ```
     *
     * @throws InvalidFamilyException in case of the name is empty
     *         or the name of a predefined family is passed
     */
    public function __construct(string $name, ?FamilyInterface $parent = null)
    {
        if ($name === '') {
            throw InvalidFamilyException::becauseNameIsEmpty();
        }

        if (self::tryFrom($name) !== null) {
            throw InvalidFamilyException::becauseNameIsBuiltIn($name);
        }

        $this->name = $name;
        $this->parent = $parent;
    }

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Windows = Family\WINDOWS;

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Linux = Family\LINUX;

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Unix = Family\UNIX;

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface BSD = Family\BSD;

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Solaris = Family\SOLARIS;

    /**
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Darwin = Family\DARWIN;

    /**
     * @var non-empty-array<non-empty-lowercase-string, FamilyInterface>
     */
    private const array CASES = [
        'windows' => self::Windows,
        'unix' => self::Unix,
        'linux' => self::Linux,
        'bsd' => self::BSD,
        'solaris' => self::Solaris,
        'darwin' => self::Darwin,
    ];

    /**
     * Returns the family of the current operating system.
     *
     * @api
     */
    public static function createFromGlobals(): FamilyInterface
    {
        static $family = new DefaultFamilyFactory()
            ->createFamily();

        return $family;
    }

    /**
     * Translates a string value into the corresponding {@see Family} case,
     * if any. If there is no matching case defined, it will return {@see null}.
     *
     * @api
     */
    public static function tryFrom(string $value): ?FamilyInterface
    {
        return self::CASES[\strtolower($value)] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Family}
     * case, if any. If there is no matching case defined,
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): FamilyInterface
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
     * @return non-empty-list<FamilyInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the name belongs to a predefined family.
     *
     * ```
     * Family::isBuiltin('linux'); // true
     * Family::isBuiltin('Haiku'); // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $family): bool
    {
        return self::tryFrom($family) !== null;
    }

    /**
     * Returns the family by its name: The predefined one in case
     * of the name is known, the custom one otherwise.
     *
     * ```
     * Family::of('linux'); // Family::Linux
     * Family::of('Haiku'); // custom "Haiku" family
     * ```
     *
     * The same custom family is returned for the same name.
     *
     * @api
     *
     * @throws InvalidFamilyException in case of the name is empty
     */
    public static function of(\Stringable|string $family): FamilyInterface
    {
        if ($family instanceof FamilyInterface) {
            return $family;
        }

        /**
         * A value referring to its own key (the family) keeps the key alive.
         *
         * @var \WeakMap<self, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $family;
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
