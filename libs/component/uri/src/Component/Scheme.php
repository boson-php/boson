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
 * The built-in schemes (the constants of this class) are instances of the
 * {@see StandardScheme}. A network scheme, which has a default port, is an
 * instance of the {@see NetworkStandardScheme}.
 *
 * ```
 * Scheme::Https;                 // NetworkStandardScheme
 * Scheme::Https->port;           // 443
 * Scheme::from('file');          // StandardScheme
 *
 * Scheme::Https instanceof StandardScheme;  // true
 * Scheme::Https instanceof Scheme;          // false
 * ```
 *
 * An instance of the {@see Scheme} itself is ALWAYS a custom
 * (non built-in) scheme:
 *
 * ```
 * new Scheme('mailto');           // Scheme
 * Scheme::fromOrCreate('mailto'); // Scheme
 * Scheme::fromOrCreate('https');  // Scheme::Https, i.e. NetworkStandardScheme
 *
 * new Scheme('https');            // InvalidSchemeException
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
 * Note: Do not check the {@see StandardScheme} type for this purpose,
 *       since its (internal) constructor is public due to the PHP
 *       limitations, so any code can create an instance of it.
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
 *
 * Note: The built-in schemes are NOT instances of the {@see Scheme} due to
 *       the PHP limitations:
 *
 *       - An object cannot be created in a class constant expression, so
 *         the constants refer to the global ones, created by the `define()`.
 *       - Creating an object evaluates all the constants of its class,
 *         including the inherited ones. So the {@see StandardScheme} cannot
 *         extend the {@see Scheme} (or implement an interface containing
 *         these constants): The constant would refer to the object which
 *         is being created right now.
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

    /**
     * Gets the (lowercase) name of the scheme.
     *
     * ```
     * $scheme = new Scheme('MailTo');
     *
     * assert($scheme->name === 'mailto');
     * ```
     *
     * @var non-empty-lowercase-string
     */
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
     * A built-in scheme cannot be created, use the {@see Scheme::from()},
     * {@see Scheme::tryFrom()} or {@see Scheme::fromOrCreate()} methods,
     * or the constants ({@see Scheme::Http}, {@see Scheme::Https}, etc.)
     * instead.
     *
     * ```
     * new Scheme('https'); // InvalidSchemeException
     * new Scheme('');      // InvalidSchemeException
     * ```
     *
     * The name must start with a letter, followed by letters, digits,
     * plus ("+"), period (".") or hyphen ("-") characters, since the
     * scheme is the only component which cannot be percent-encoded.
     *
     * ```
     * new Scheme('a/b');  // InvalidSchemeException
     * new Scheme('1abc'); // InvalidSchemeException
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
     * Use it instead of the {@see StandardScheme} type check, which can
     * be bypassed by creating the instance manually.
     *
     * ```
     * if (Scheme::isBuiltin($uri->scheme->name)) {
     *     // A built-in scheme
     * }
     * ```
     *
     * @api
     *
     * @param non-empty-string $scheme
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
     *
     * @param non-empty-string $value
     */
    public static function tryFrom(string $value): ?StandardScheme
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
     * Scheme::from('mailto'); // InvalidSchemeException
     * ```
     *
     * @api
     *
     * @param non-empty-string $value
     *
     * @throws InvalidSchemeException if there is no matching case defined
     */
    public static function from(string $value): StandardScheme
    {
        return self::tryFrom($value)
            ?? throw InvalidSchemeException::becauseNameIsUnknown($value);
    }

    /**
     * Translates a string value into the corresponding {@see Scheme}
     * case, if any. If there is no matching case defined, it will create
     * a new scheme with the given name.
     *
     * ```
     * assert(Scheme::fromOrCreate('https') === Scheme::Https);
     * assert(Scheme::fromOrCreate('mailto') instanceof Scheme);
     * ```
     *
     * The created scheme is reused while it is referenced somewhere, so
     * the same name returns the same instance:
     *
     * ```
     * $scheme = Scheme::fromOrCreate('mailto');
     *
     * assert(Scheme::fromOrCreate('mailto') === $scheme);
     * assert(Scheme::fromOrCreate('MAILTO') === $scheme);
     * ```
     *
     * @api
     *
     * @param non-empty-string $value
     */
    public static function fromOrCreate(string $value): StandardScheme|self
    {
        /**
         * The set of the created (and still referenced) schemes, where
         * a key and a value are the same scheme. The entry is removed
         * automatically when the scheme is no longer referenced.
         *
         * Note: A readonly class cannot declare static properties,
         *       so the set is stored in a static variable.
         *
         * @var \WeakMap<self, self> $created
         */
        static $created = new \WeakMap();

        $known = self::tryFrom($value);

        if ($known !== null) {
            return $known;
        }

        $name = \strtolower($value);

        foreach ($created as $scheme) {
            if ($scheme->name === $name) {
                return $scheme;
            }
        }

        $created[$scheme = new self($value)] = $scheme;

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
     * @return non-empty-list<StandardScheme>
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

    /**
     * Returns the (lowercase) name of the scheme.
     *
     * ```
     * assert(new Scheme('MailTo')->toString() === 'mailto');
     * ```
     *
     * @return non-empty-lowercase-string
     */
    public function toString(): string
    {
        return $this->name;
    }

    /**
     * Returns the (encoded) string representation of the scheme
     * for the {@see \json_encode()}.
     *
     * ```
     * echo json_encode(new Scheme('mailto')); // "mailto"
     * ```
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
