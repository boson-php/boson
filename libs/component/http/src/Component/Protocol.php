<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component;

use Boson\Component\Http\Component\Protocol\ProtocolImpl;
use Boson\Component\Http\Exception\InvalidProtocolException;
use Boson\Contracts\Http\Component\ProtocolInterface;

require_once __DIR__ . '/Protocol/constants.php';

/**
 * Implements enum-like structure representing predefined protocols.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Protocol implements ProtocolInterface
{
    use ProtocolImpl;

    /**
     * @var non-empty-string|null
     */
    public ?string $version;

    /**
     * Creates the protocol with the given name and version.
     *
     * ```
     * new Protocol('websocket');
     * new Protocol('IRC', '6.9');
     * ```
     *
     * @throws InvalidProtocolException in case of the name or the version
     *         is not a token
     */
    public function __construct(string $name, ?string $version = null)
    {
        self::assertValidName($name);
        self::assertValidVersion($version);

        $this->name = $name;
        $this->version = $version;
    }

    public function toString(): string
    {
        if ($this->version === null) {
            return $this->name;
        }

        return $this->name . '/' . $this->version;
    }

    /**
     * The first version of the protocol with the versioned messages.
     *
     * @link https://datatracker.ietf.org/doc/html/rfc1945
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ProtocolInterface Http10 = Protocol\HTTP_1_0;

    /**
     * The version of the protocol with the textual messages
     * and the persistent connections.
     *
     * @link https://httpwg.org/specs/rfc9112.html
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ProtocolInterface Http11 = Protocol\HTTP_1_1;

    /**
     * The version of the protocol with the binary framing and the
     * multiplexing of the messages over a single connection.
     *
     * Note: This major version does not define any minor versions, so
     *       the version of the protocol is `2`, while the minor version
     *       "0" is implied.
     *
     * @link https://httpwg.org/specs/rfc9113.html
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ProtocolInterface Http20 = Protocol\HTTP_2_0;

    /**
     * The version of the protocol over the QUIC transport.
     *
     * Note: This major version does not define any minor versions, so
     *       the version of the protocol is `3`, while the minor version
     *       "0" is implied.
     *
     * @link https://httpwg.org/specs/rfc9114.html
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ProtocolInterface Http30 = Protocol\HTTP_3_0;

    public const ProtocolInterface Http2 = self::Http20;

    public const ProtocolInterface Http3 = self::Http30;

    /**
     * @var non-empty-array<non-empty-string, ProtocolInterface>
     */
    private const array CASES = [
        'HTTP/1.0' => self::Http10,
        'HTTP/1.1' => self::Http11,
        'HTTP/2' => self::Http20,
        'HTTP/3' => self::Http30,
    ];

    /**
     * When a major version of HTTP does not define any
     * minor versions, the minor version "0" is implied.
     *
     * @link https://httpwg.org/specs/rfc9110.html#protocol.version
     *
     * @var non-empty-array<non-empty-string, ProtocolInterface>
     */
    private const array ALIASES = [
        'HTTP/2.0' => self::Http20,
        'HTTP/3.0' => self::Http30,
    ];

    /**
     * Translates a string value into the corresponding {@see Protocol}
     * case, if any. If there is no matching case defined,
     * it will return {@see null}.
     *
     * ```
     * Protocol::tryFrom('http/1.1'); // Protocol::Http11
     * Protocol::tryFrom('HTTP/2');   // Protocol::Http20
     * Protocol::tryFrom('HTTP/2.0'); // Protocol::Http20
     * ```
     *
     * @api
     */
    public static function tryFrom(string $value): ?ProtocolInterface
    {
        // Only the name of a protocol is case-insensitive
        $length = \strcspn($value, '/');
        $value = \strtoupper(\substr($value, 0, $length)) . \substr($value, $length);

        return self::CASES[$value] ?? self::ALIASES[$value] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Protocol}
     * case, if any. If there is no matching case defined,
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): ProtocolInterface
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
     * @return non-empty-list<ProtocolInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the value belongs to a predefined protocol.
     *
     * ```
     * Protocol::isBuiltin('http/1.1');  // true
     * Protocol::isBuiltin('websocket'); // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $protocol): bool
    {
        return self::tryFrom($protocol) !== null;
    }

    /**
     * Returns the protocol by its value. The same value is the same protocol.
     *
     * ```
     * assert(Protocol::of('HTTP/1.1') === Protocol::Http11);
     * assert(Protocol::of('IRC/6.9') === Protocol::of('irc/6.9'));
     * ```
     *
     * A non-standard protocol may be defined by the function:
     *
     * ```
     * $protocol = Protocol::of('irc/6.9', static fn(Protocol $base) => new Protocol(
     *     name: \strtoupper($base->name),
     *     version: $base->version,
     * ));
     * ```
     *
     * @api
     *
     * @param (\Closure(self): ProtocolInterface)|null $otherwise defines the
     *        protocol which is neither predefined nor defined yet
     *
     * @throws InvalidProtocolException in case of the name or the version
     *         of the protocol is not a token
     */
    public static function of(\Stringable|string $protocol, ?\Closure $otherwise = null): ProtocolInterface
    {
        if ($protocol instanceof ProtocolInterface) {
            return $protocol;
        }

        $value = (string) $protocol;
        $known = self::tryFrom($value);

        if ($known !== null) {
            return $known;
        }

        /** @var \WeakMap<ProtocolInterface, true> $created */
        static $created = new \WeakMap();

        $segments = \explode('/', $value, 2);
        $base = new self($segments[0], $segments[1] ?? null);

        foreach ($created as $existing => $_) {
            if ($existing->equals($base)) {
                return $existing;
            }
        }

        $created[$result = self::create($base, $otherwise)] = true;

        return $result;
    }

    /**
     * @param (\Closure(self): ProtocolInterface)|null $otherwise
     */
    private static function create(self $base, ?\Closure $otherwise): ProtocolInterface
    {
        if ($otherwise === null) {
            return $base;
        }

        return $otherwise($base);
    }
}
