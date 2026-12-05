<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component;

use Boson\Component\Uri\Component\Scheme\NetworkStandardScheme;
use Boson\Component\Uri\Component\Scheme\SchemeImpl;
use Boson\Component\Uri\Component\Scheme\StandardScheme;
use Boson\Component\Uri\Exception\InvalidUriComponentException;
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
 * new Scheme('https');            // InvalidUriComponentException
 * ```
 *
 * So, to check whether the scheme is a built-in one, use the
 * {@see StandardScheme} type instead of the {@see Scheme}:
 *
 * ```
 * if ($scheme instanceof StandardScheme) {
 *     // A built-in scheme
 * }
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
final readonly class Scheme implements SchemeInterface
{
    use SchemeImpl {
        SchemeImpl::__construct as private __schemeImplConstruct;
    }

    /**
     * HTTP (Hypertext Transfer Protocol) is an application layer protocol
     * in the Internet protocol suite model for distributed, collaborative,
     * hypermedia information systems.
     *
     * HTTP is the foundation of data communication for the World Wide Web,
     * where hypertext documents include hyperlinks to other resources that
     * the user can easily access, for example by a mouse click or by tapping
     * the screen in a web browser.
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Http = Scheme\HTTP;

    /**
     * Hypertext Transfer Protocol Secure (HTTPS) is an extension of the
     * Hypertext Transfer Protocol (HTTP). It uses encryption for secure
     * communication over a computer network and is widely used on the Internet.
     *
     * In HTTPS, the communication protocol is encrypted using Transport
     * Layer Security (TLS) or, formerly, Secure Sockets Layer (SSL).
     * The protocol is therefore also referred to as HTTP over TLS,
     * or HTTP over SSL.
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Https = Scheme\HTTPS;

    /**
     * Data URLs, URLs prefixed with the `data:` scheme, allow content creators
     * to embed small files inline in documents. They were formerly known
     * as 'data URIs' until that name was retired by the WHATWG.
     *
     * Data URLs are composed of four parts:
     * - A prefix (`data:`);
     * - A MIME type indicating the type of data
     * - An optional base64 token if non-textual
     * - And the data itself.
     *
     * ```
     * data:[<media-type>][;base64],<data>
     * ```
     *
     * For example, the `text/plain` data `Hello, World!`. Note how the  comma
     * is {@link https://developer.mozilla.org/en-US/docs/Glossary/Percent-encoding percent-encoded}
     * as `%2C`, and the space character as `%20`.
     *
     * ```
     * data:,Hello%2C%20World%21
     * ```
     *
     * The base64-encoded version of the above.
     *
     * ```
     * data:text/plain;base64,SGVsbG8sIFdvcmxkIQ==
     * ```
     *
     * An HTML document with `<h1>Hello, World!</h1>`.
     *
     * ```
     * data:text/html,%3Ch1%3EHello%2C%20World%21%3C%2Fh1%3E
     * ```
     *
     * An HTML document with `<script>alert('hi');</script>` that executes a
     * JavaScript alert. Note that the closing script tag is required.
     *
     * ```
     * data:text/html,%3Cscript%3Ealert%28%27hi%27%29%3B%3C%2Fscript%3E
     * ```
     *
     * @link https://developer.mozilla.org/en-US/docs/Web/URI/Reference/Schemes/data
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StandardScheme Data = Scheme\DATA;

    /**
     * The host-specific file names.
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StandardScheme File = Scheme\FILE;

    /**
     * FTP (File Transfer Protocol) is an insecure protocol for transferring
     * files from one host to another over the Internet.
     *
     * For many years it was the defacto standard way of transferring files,
     * but as it is inherently insecure, it is no longer supported by many
     * hosting accounts. Instead, you should use SFTP (a secure, encrypted
     * version of FTP) or another secure method for transferring files like
     * Rsync over SSH.
     *
     * @link https://developer.mozilla.org/en-US/docs/Glossary/FTP
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Ftp = Scheme\FTP;

    /**
     * @link https://datatracker.ietf.org/doc/html/rfc4266
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Gopher = Scheme\GOPHER;

    /**
     * @link https://developer.mozilla.org/en-US/docs/Web/API/WebSockets_API
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const NetworkStandardScheme Ws = Scheme\WS;

    /**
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
     * Creates a custom (non built-in) scheme.
     *
     * To get a built-in scheme, use the {@see Scheme::from()},
     * {@see Scheme::tryFrom()} or {@see Scheme::fromOrCreate()} methods,
     * or the constants ({@see Scheme::Http}, {@see Scheme::Https}, etc.).
     *
     *
     * @throws InvalidUriComponentException in case of the name is empty
     *         or the name of a built-in scheme is passed
     */
    public function __construct(string $name)
    {
        if ($name === '') {
            throw InvalidUriComponentException::becauseSchemeIsEmpty();
        }

        if (self::tryFrom($name) !== null) {
            throw InvalidUriComponentException::becauseSchemeIsBuiltIn($name);
        }

        $this->__schemeImplConstruct($name);
    }

    /**
     * Translates a string value into the corresponding {@see Scheme} case,
     * if any. If there is no matching case defined, it will return {@see null}.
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
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @param non-empty-string $value
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): StandardScheme
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Translates a string value into the corresponding {@see Scheme}
     * case, if any. If there is no matching case defined, it will create
     * a new scheme with the given name.
     *
     * The created scheme is reused while it is referenced somewhere, so
     * the same name returns the same instance:
     *
     * ```
     * Scheme::fromOrCreate('https'); // Scheme::Https
     *
     * Scheme::fromOrCreate('foo') === Scheme::fromOrCreate('foo'); // true
     * ```
     *
     * @api
     *
     * @param non-empty-string $value
     */
    public static function fromOrCreate(string $value): SchemeInterface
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
     * Return a packed {@see array} of all cases in an enumeration,
     * in order of declaration.
     *
     * @api
     *
     * @return non-empty-list<StandardScheme>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }
}
