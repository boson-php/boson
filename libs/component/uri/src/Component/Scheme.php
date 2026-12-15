<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\Scheme\NetworkStandardScheme;
use Boson\Component\Uri\Component\Scheme\StandardScheme;
use Boson\Component\Uri\Exception\InvalidSchemeException;
use Boson\Contracts\Uri\Component\SchemeInterface;

require_once __DIR__ . '/Scheme/constants.php';

/**
 * Implements enum-like structure representing most popular known URI schemes.
 *
 * The built-in schemes are the constants of this class. A network
 * scheme constant additionally provides its default port.
 *
 * ```
 * Scheme::Https->port; // 443
 * ```
 *
 * An instance of the {@see Scheme} itself is ALWAYS a custom
 * (non built-in) scheme:
 *
 * ```
 * new Scheme('mailto'); // custom scheme
 * Scheme::of('mailto'); // custom scheme
 * Scheme::of('https');  // Scheme::Https
 *
 * new Scheme('https');  // InvalidSchemeException
 * ```
 *
 * So, to check whether the scheme is a built-in one, use the
 * {@see Scheme::isBuiltin()} method:
 *
 * ```
 * if (Scheme::isBuiltin($scheme->name)) {
 *     // A built-in scheme
 * }
 * ```
 *
 * Note: Unlike the native PHP enum, the identity of a scheme is NOT
 *       preserved by the {@see serialize()} and {@see unserialize()},
 *       so the schemes should be compared using the {@see equals()}
 *       method instead of the `===` operator:
 *
 * ```
 * $scheme = unserialize(serialize(Scheme::Https));
 *
 * assert($scheme === Scheme::Https);       // fails
 * assert($scheme->equals(Scheme::Https));  // OK
 * ```
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Scheme implements
    SchemeInterface,
    \JsonSerializable
{
    /**
     * Hypertext Transfer Protocol.
     *
     * @link https://developer.mozilla.org/en-US/docs/Web/HTTP
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Http = Scheme\HTTP;

    /**
     * Hypertext Transfer Protocol over TLS.
     *
     * @link https://developer.mozilla.org/en-US/docs/Glossary/HTTPS
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Https = Scheme\HTTPS;

    /**
     * Data embedded inline into the URL.
     *
     * @link https://developer.mozilla.org/en-US/docs/Web/URI/Reference/Schemes/data
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StandardScheme Data = Scheme\DATA;

    /**
     * Host-specific file names.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc8089
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StandardScheme File = Scheme\FILE;

    /**
     * File Transfer Protocol.
     *
     * @link https://developer.mozilla.org/en-US/docs/Glossary/FTP
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Ftp = Scheme\FTP;

    /**
     * Gopher protocol.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc4266
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Gopher = Scheme\GOPHER;

    /**
     * WebSocket protocol.
     *
     * @link https://developer.mozilla.org/en-US/docs/Web/API/WebSockets_API
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Ws = Scheme\WS;

    /**
     * WebSocket protocol over TLS.
     *
     * @link https://developer.mozilla.org/en-US/docs/Web/API/WebSockets_API
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Wss = Scheme\WSS;

    /**
     * @var non-empty-array<non-empty-lowercase-string, StandardScheme>
     */
    private const array CASES = [
        'http' => self::Http,
        'https' => self::Https,
        'data' => self::Data,
        'file' => self::File,
        'ftp' => self::Ftp,
        'gopher' => self::Gopher,
        'ws' => self::Ws,
        'wss' => self::Wss,
    ];

    public string $name;

    /**
     * Creates a custom (non built-in) scheme.
     *
     * The name is case-insensitive and is converted to lowercase.
     *
     * ```
     * $scheme = new Scheme('MailTo');
     *
     * assert((string) $scheme === 'mailto');
     * ```
     *
     * A built-in scheme cannot be created, use the {@see Scheme::of()}
     * method or the constants instead.
     *
     * ```
     * new Scheme('https'); // InvalidSchemeException
     * new Scheme('a/b');   // InvalidSchemeException
     * ```
     *
     * @throws InvalidSchemeException in case of the name is empty, contains
     *         invalid characters or the name of a built-in scheme is passed
     */
    public function __construct(string $name)
    {
        if ($name === '') {
            throw InvalidSchemeException::becauseNameIsEmpty();
        }

        // Unlike other components, the scheme cannot be percent-encoded,
        // so a name like "a/b" or "x:y" would break the URI structure
        if (\preg_match('/^[a-zA-Z][a-zA-Z0-9+.\-]*$/', $name) !== 1) {
            throw InvalidSchemeException::becauseNameIsInvalid($name);
        }

        if (self::tryFrom($name) !== null) {
            throw InvalidSchemeException::becauseNameIsBuiltIn($name);
        }

        $this->name = \strtolower($name);
    }

    /**
     * Checks whether the given scheme name is a built-in one.
     *
     * The name is case-insensitive.
     *
     * ```
     * assert(Scheme::isBuiltin('https') === true);
     * assert(Scheme::isBuiltin('HTTPS') === true);
     * assert(Scheme::isBuiltin('mailto') === false);
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $scheme): bool
    {
        return self::tryFrom($scheme) !== null;
    }

    /**
     * Translates a string value into the corresponding {@see Scheme} case,
     * if any. If there is no matching case defined, it will return {@see null}.
     *
     * The name is case-insensitive.
     *
     * ```
     * assert(Scheme::tryFrom('https') === Scheme::Https);
     * assert(Scheme::tryFrom('HTTPS') === Scheme::Https);
     * assert(Scheme::tryFrom('mailto') === null);
     * ```
     *
     * @api
     */
    public static function tryFrom(string $value): ?SchemeInterface
    {
        return self::CASES[\strtolower($value)] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Scheme}
     * case, if any. If there is no matching case defined,
     * it will throw {@see InvalidSchemeException}.
     *
     * The name is case-insensitive.
     *
     * ```
     * assert(Scheme::from('https') === Scheme::Https);
     * assert(Scheme::from('HTTPS') === Scheme::Https);
     *
     * Scheme::from('mailto'); // ValueError
     * ```
     *
     * @api
     *
     * @throws \ValueError in case of there is no matching case defined
     */
    public static function from(string $value): SchemeInterface
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Returns the scheme with the given name: The corresponding
     * {@see Scheme} case, if any, or a custom scheme otherwise.
     *
     * ```
     * assert(Scheme::of('https') === Scheme::Https);
     * assert(Scheme::of('mailto') instanceof Scheme);
     * ```
     *
     * The custom scheme is reused while it is referenced somewhere, so
     * the same name returns the same instance:
     *
     * ```
     * $scheme = Scheme::of('mailto');
     *
     * assert(Scheme::of('mailto') === $scheme);
     * assert(Scheme::of('MAILTO') === $scheme);
     * ```
     *
     * @api
     *
     * @throws InvalidSchemeException in case of the name is empty or
     *         contains invalid characters
     */
    public static function of(string $value): SchemeInterface
    {
        /**
         * The set of the created (and still referenced) schemes. The entry
         * is removed right after the scheme is no longer referenced.
         *
         * Note: A readonly class cannot declare static properties,
         *       so the set is stored in a static variable.
         *
         * Note: The value must not be the scheme itself, otherwise the
         *       entry refers to its own key and keeps it alive until
         *       the cycle collection.
         *
         * @var \WeakMap<self, true> $created
         */
        static $created = new \WeakMap();

        $known = self::tryFrom($value);

        if ($known !== null) {
            return $known;
        }

        $name = \strtolower($value);

        foreach ($created as $scheme => $_) {
            if ($scheme->name === $name) {
                return $scheme;
            }
        }

        $created[$scheme = new self($value)] = true;

        return $scheme;
    }

    /**
     * Returns a packed {@see array} of all the built-in schemes,
     * in order of declaration.
     *
     * ```
     * foreach (Scheme::cases() as $scheme) {
     *     echo $scheme; // "http", "https", "data", "file", ...
     * }
     * ```
     *
     * @api
     *
     * @return non-empty-list<SchemeInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof SchemeInterface
                && $other->name === $this->name);
    }

    public function toString(): string
    {
        return $this->name;
    }

    /**
     * The same as {@see toString()}.
     */
    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
