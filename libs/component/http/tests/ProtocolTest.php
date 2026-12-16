<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\Protocol;
use Boson\Component\Http\Exception\InvalidProtocolException;
use Boson\Contracts\Http\Component\ProtocolInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class ProtocolTest
{
    #[DataSet([Protocol::Http10, 'HTTP', '1.0', 'HTTP/1.0'])]
    #[DataSet([Protocol::Http11, 'HTTP', '1.1', 'HTTP/1.1'])]
    #[DataSet([Protocol::Http20, 'HTTP', '2', 'HTTP/2'])]
    #[DataSet([Protocol::Http30, 'HTTP', '3', 'HTTP/3'])]
    public function testPredefinedProtocol(ProtocolInterface $protocol, string $name, string $version, string $value): void
    {
        Assert::same($protocol->name, $name);
        Assert::same($protocol->version, $version);
        Assert::same($protocol->toString(), $value);
        Assert::same((string) $protocol, $value);
        Assert::same(Protocol::of($value), $protocol);
    }

    public function testIsBuiltin(): void
    {
        Assert::true(Protocol::isBuiltin('HTTP/1.1'));
        Assert::true(Protocol::isBuiltin('http/2'));
        Assert::false(Protocol::isBuiltin('HTTP'));
        Assert::false(Protocol::isBuiltin('HTTP/4'));
        Assert::false(Protocol::isBuiltin('websocket'));
    }

    /**
     * @link https://httpwg.org/specs/rfc9110.html#field.upgrade
     */
    #[DataSet(['IRC/6.9', 'IRC', '6.9'])]
    #[DataSet(['RTA/x11', 'RTA', 'x11'])]
    #[DataSet(['SHTTP/1.3', 'SHTTP', '1.3'])]
    #[DataSet(['CUSTOM/42.0', 'CUSTOM', '42.0'])]
    #[DataSet(['websocket', 'websocket', null])]
    public function testNonStandardProtocolIsCreated(string $value, string $name, ?string $version): void
    {
        $protocol = Protocol::of($value);

        Assert::same($protocol->name, $name);
        Assert::same($protocol->version, $version);
        Assert::same($protocol->toString(), $value);
        Assert::same((string) $protocol, $value);
        Assert::null(Protocol::tryFrom($value));
    }

    /**
     * Only the name of a protocol is case-insensitive.
     */
    #[DataSet(['http/1.0', Protocol::Http10])]
    #[DataSet(['Http/1.1', Protocol::Http11])]
    #[DataSet(['http/2', Protocol::Http20])]
    #[DataSet(['hTTP/3', Protocol::Http30])]
    public function testPredefinedProtocolIsCaseInsensitive(string $value, ProtocolInterface $expected): void
    {
        Assert::same(Protocol::of($value), $expected);
        Assert::same(Protocol::tryFrom($value), $expected);
    }

    /**
     * The minor version "0" is implied in case of a major
     * version does not define any minor versions.
     *
     * @link https://httpwg.org/specs/rfc9110.html#protocol.version
     */
    #[DataSet(['HTTP/2.0', Protocol::Http20])]
    #[DataSet(['HTTP/3.0', Protocol::Http30])]
    public function testImpliedMinorVersion(string $value, ProtocolInterface $expected): void
    {
        Assert::same(Protocol::of($value), $expected);
        Assert::same(Protocol::tryFrom($value), $expected);
    }

    /**
     * A protocol name is registered with a preferred case,
     * so the given one is kept.
     */
    public function testCaseOfNonStandardProtocolIsKept(): void
    {
        Assert::same(Protocol::of('WebSocket')->name, 'WebSocket');
        Assert::same(new Protocol('irc', '6.9')->toString(), 'irc/6.9');
    }

    public function testProtocolWithPredefinedValueIsCreated(): void
    {
        $protocol = new Protocol('HTTP', '1.1');

        Assert::same($protocol->toString(), 'HTTP/1.1');
        Assert::notSame($protocol, Protocol::Http11);
        Assert::true($protocol->equals(Protocol::Http11));
    }

    public function testNonStandardProtocolIsReused(): void
    {
        $protocol = Protocol::of('IRC/6.9');

        Assert::same(Protocol::of('IRC/6.9'), $protocol);
        Assert::same(Protocol::of('irc/6.9'), $protocol);
        Assert::notSame(Protocol::of('IRC/7.0'), $protocol);
        Assert::notSame(Protocol::of('IRC'), $protocol);
        Assert::notSame(new Protocol('IRC', '6.9'), $protocol);
    }

    public function testUnusedNonStandardProtocolIsNotKept(): void
    {
        $reference = \WeakReference::create(Protocol::of('UNUSED/1'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testNonStandardProtocolIsCreatedByFunction(): void
    {
        $protocol = Protocol::of('rta/x11', static fn(Protocol $base): Protocol => new Protocol(
            name: \strtoupper($base->name),
            version: $base->version,
        ));

        Assert::same($protocol->toString(), 'RTA/x11');
        Assert::same(Protocol::of('rta/x11'), $protocol);
    }

    public function testReusedProtocolIsNotCreatedAgain(): void
    {
        $protocol = Protocol::of('SHTTP/1.3');

        $actual = Protocol::of('shttp/1.3', static function (): never {
            Assert::fail('The function must not be called');
        });

        Assert::same($actual, $protocol);
    }

    public function testPredefinedProtocolIsNotReplaced(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new Protocol('IRC', '6.9');

        Assert::same(Protocol::of('http/1.1', $otherwise), Protocol::Http11);
        Assert::same(Protocol::of('HTTP/2.0', $otherwise), Protocol::Http20);
        Assert::same(Protocol::of($given, $otherwise), $given);
    }

    public function testGivenProtocolIsReturnedAsIs(): void
    {
        $protocol = new Protocol('IRC', '6.9');

        Assert::same(Protocol::of($protocol), $protocol);
    }

    public function testStringableProtocolIsCreated(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                return 'HTTP/1.1';
            }
        };

        Assert::same(Protocol::of($stringable), Protocol::Http11);
    }

    public function testProtocolsAreEqualByNameAndVersion(): void
    {
        Assert::true(new Protocol('IRC', '6.9')->equals(new Protocol('irc', '6.9')));
        Assert::true(new Protocol('websocket')->equals(new Protocol('WebSocket')));
        Assert::false(new Protocol('IRC', '6.9')->equals(new Protocol('IRC', '7.0')));
        Assert::false(new Protocol('IRC', '6.9')->equals(new Protocol('IRC')));
        Assert::false(new Protocol('RTA', 'x11')->equals(new Protocol('RTA', 'X11')));
        Assert::false(Protocol::Http11->equals(Protocol::Http20));
        Assert::false(Protocol::Http11->equals('HTTP/1.1'));
    }

    /**
     * The name and the version of a protocol are the tokens of the RFC 9110.
     */
    #[DataSet([''], 'empty')]
    #[DataSet(['/1.1'], 'empty name')]
    #[DataSet(['HTTP/'], 'empty version')]
    #[DataSet(['HT TP/1.1'], 'space in the name')]
    #[DataSet(['HTTP/1 1'], 'space in the version')]
    #[DataSet(["HTTP/1.1\r\n"], 'line break')]
    #[DataSet(['HTTP/1.1/2'], 'second slash')]
    public function testInvalidProtocolIsRejected(string $value): never
    {
        Expect::exception(InvalidProtocolException::class);

        Protocol::of($value);
    }

    public function testInvalidVersionIsRejectedByConstructor(): never
    {
        Expect::exception(InvalidProtocolException::class)
            ->withMessage('Protocol version cannot be empty');

        new Protocol('IRC', '');
    }

    public function testCasesAreResolvable(): void
    {
        Assert::count(Protocol::cases(), 4);

        foreach (Protocol::cases() as $case) {
            Assert::same(Protocol::from($case->toString()), $case);
        }
    }

    public function testUnknownProtocolIsRejectedByFrom(): never
    {
        Expect::exception(\ValueError::class);

        Protocol::from('IRC/6.9');
    }
}
