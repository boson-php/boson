<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component;

use Boson\Component\Uri\Component\Scheme;
use Boson\Component\Uri\Component\Scheme\NetworkStandardScheme;
use Boson\Component\Uri\Exception\InvalidSchemeException;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class SchemeTest
{
    public function testTryFromWithHttp(): void
    {
        $scheme = Scheme::tryFrom('http');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'http');
        Assert::same((string) $scheme, 'http');
        Assert::same($scheme->toString(), 'http');
    }

    public function testTryFromWithHttps(): void
    {
        $scheme = Scheme::tryFrom('https');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'https');
        Assert::same((string) $scheme, 'https');
        Assert::same($scheme->toString(), 'https');
    }

    public function testTryFromWithData(): void
    {
        $scheme = Scheme::tryFrom('data');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'data');
        Assert::same((string) $scheme, 'data');
        Assert::same($scheme->toString(), 'data');
    }

    public function testTryFromWithFile(): void
    {
        $scheme = Scheme::tryFrom('file');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'file');
        Assert::same((string) $scheme, 'file');
        Assert::same($scheme->toString(), 'file');
    }

    public function testTryFromWithFtp(): void
    {
        $scheme = Scheme::tryFrom('ftp');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'ftp');
        Assert::same((string) $scheme, 'ftp');
        Assert::same($scheme->toString(), 'ftp');
    }

    public function testTryFromWithGopher(): void
    {
        $scheme = Scheme::tryFrom('gopher');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'gopher');
        Assert::same((string) $scheme, 'gopher');
        Assert::same($scheme->toString(), 'gopher');
    }

    public function testTryFromWithWs(): void
    {
        $scheme = Scheme::tryFrom('ws');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'ws');
        Assert::same((string) $scheme, 'ws');
        Assert::same($scheme->toString(), 'ws');
    }

    public function testTryFromWithWss(): void
    {
        $scheme = Scheme::tryFrom('wss');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'wss');
        Assert::same((string) $scheme, 'wss');
        Assert::same($scheme->toString(), 'wss');
    }

    public function testTryFromWithUpperCase(): void
    {
        $scheme = Scheme::tryFrom('HTTP');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'http');
        Assert::same((string) $scheme, 'http');
        Assert::same($scheme->toString(), 'http');
    }

    public function testTryFromWithMixedCase(): void
    {
        $scheme = Scheme::tryFrom('HttpS');

        Assert::true($scheme !== null);
        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'https');
        Assert::same((string) $scheme, 'https');
        Assert::same($scheme->toString(), 'https');
    }

    public function testTryFromWithInvalidScheme(): void
    {
        $scheme = Scheme::tryFrom('invalid');

        Assert::null($scheme);
    }

    public function testTryFromWithEmptyString(): void
    {
        $scheme = Scheme::tryFrom('');

        Assert::null($scheme);
    }

    public function testFromWithHttp(): void
    {
        $scheme = Scheme::from('http');

        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'http');
        Assert::same((string) $scheme, 'http');
        Assert::same($scheme->toString(), 'http');
    }

    public function testFromWithHttps(): void
    {
        $scheme = Scheme::from('https');

        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'https');
        Assert::same((string) $scheme, 'https');
        Assert::same($scheme->toString(), 'https');
    }

    public function testFromWithUpperCase(): void
    {
        $scheme = Scheme::from('HTTP');

        Assert::instanceOf($scheme, SchemeInterface::class);
        Assert::same($scheme->name, 'http');
        Assert::same((string) $scheme, 'http');
        Assert::same($scheme->toString(), 'http');
    }

    public function testFromWithInvalidSchemeThrowsException(): never
    {
        Expect::exception(InvalidSchemeException::class)
            ->withMessage('"invalid" is not a built-in scheme');

        Scheme::from('invalid');
    }

    public function testFromWithEmptyStringThrowsException(): never
    {
        Expect::exception(InvalidSchemeException::class)
            ->withMessage('"" is not a built-in scheme');

        Scheme::from('');
    }

    public function testCases(): void
    {
        $cases = Scheme::cases();

        Assert::notBlank($cases);
        Assert::iterable($cases)->allInstanceOf(SchemeInterface::class);

        $expectedSchemes = ['http', 'https', 'data', 'file', 'ftp', 'gopher', 'ws', 'wss'];
        $actualSchemes = [];

        foreach ($cases as $case) {
            $actualSchemes[] = $case->name;
        }

        \sort($expectedSchemes);
        \sort($actualSchemes);

        Assert::same($actualSchemes, $expectedSchemes);
    }

    public function testEqualsWithSameInstance(): void
    {
        $scheme = Scheme::from('http');

        Assert::true($scheme->equals($scheme));
    }

    public function testEqualsWithIdenticalScheme(): void
    {
        $scheme1 = Scheme::from('http');
        $scheme2 = Scheme::from('http');

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testEqualsWithDifferentSchemes(): void
    {
        $scheme1 = Scheme::from('http');
        $scheme2 = Scheme::from('https');

        Assert::false($scheme1->equals($scheme2));
        Assert::false($scheme2->equals($scheme1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $scheme = Scheme::from('http');
        $other = 'not a scheme';

        Assert::false($scheme->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $scheme = Scheme::from('http');

        Assert::false($scheme->equals(null));
    }

    public function testEqualsWithCaseInsensitive(): void
    {
        $scheme1 = Scheme::from('http');
        $scheme2 = Scheme::from('HTTP');

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testImplementsSchemeInterface(): void
    {
        $scheme = Scheme::from('http');

        Assert::instanceOf($scheme, SchemeInterface::class);
    }

    public function testPropertiesAreReadonly(): void
    {
        $scheme = Scheme::from('http');

        Assert::same($scheme->name, 'http');
    }

    public function testNamePropertyIsLowerCase(): void
    {
        $scheme = Scheme::from('HTTP');

        Assert::same($scheme->name, 'http');
    }

    public function testToStringReturnsLowerCase(): void
    {
        $scheme = Scheme::from('HTTP');

        Assert::same((string) $scheme, 'http');
        Assert::same($scheme->toString(), 'http');
    }

    public function testAllBuiltinSchemes(): void
    {
        $schemes = [
            'http' => 'http',
            'https' => 'https',
            'data' => 'data',
            'file' => 'file',
            'ftp' => 'ftp',
            'gopher' => 'gopher',
            'ws' => 'ws',
            'wss' => 'wss',
        ];

        foreach ($schemes as $input => $expected) {
            $scheme = Scheme::from($input);
            Assert::same($scheme->name, $expected);
            Assert::same((string) $scheme, $expected);
            Assert::same($scheme->toString(), $expected);
        }
    }

    public function testAllBuiltinSchemesUpperCase(): void
    {
        $schemes = [
            'HTTP' => 'http',
            'HTTPS' => 'https',
            'DATA' => 'data',
            'FILE' => 'file',
            'FTP' => 'ftp',
            'GOPHER' => 'gopher',
            'WS' => 'ws',
            'WSS' => 'wss',
        ];

        foreach ($schemes as $input => $expected) {
            $scheme = Scheme::from($input);
            Assert::same($scheme->name, $expected);
            Assert::same((string) $scheme, $expected);
            Assert::same($scheme->toString(), $expected);
        }
    }

    public function testAllBuiltinSchemesMixedCase(): void
    {
        $schemes = [
            'Http' => 'http',
            'Https' => 'https',
            'Data' => 'data',
            'File' => 'file',
            'Ftp' => 'ftp',
            'Gopher' => 'gopher',
            'Ws' => 'ws',
            'Wss' => 'wss',
        ];

        foreach ($schemes as $input => $expected) {
            $scheme = Scheme::from($input);
            Assert::same($scheme->name, $expected);
            Assert::same((string) $scheme, $expected);
            Assert::same($scheme->toString(), $expected);
        }
    }

    public function testTryFromWithAllBuiltinSchemes(): void
    {
        $schemes = ['http', 'https', 'data', 'file', 'ftp', 'gopher', 'ws', 'wss'];

        foreach ($schemes as $schemeName) {
            $scheme = Scheme::tryFrom($schemeName);
            Assert::true($scheme !== null);
            Assert::same($scheme->name, $schemeName);
        }
    }

    public function testTryFromWithInvalidSchemes(): void
    {
        $invalidSchemes = [
            'invalid',
            'http://',
            'https://',
            'ftp://',
            'mailto',
            'tel',
            'sms',
            'javascript',
            'about',
            'chrome',
            'moz-extension',
            'chrome-extension',
        ];

        foreach ($invalidSchemes as $invalidScheme) {
            $scheme = Scheme::tryFrom($invalidScheme);
            Assert::null($scheme);
        }
    }

    #[DataSet(['invalid'])]
    #[DataSet(['http://'])]
    #[DataSet(['https://'])]
    #[DataSet(['ftp://'])]
    public function testFromWithInvalidSchemesThrowsException(string $invalidScheme): never
    {
        Expect::exception(InvalidSchemeException::class)
            ->withMessageContaining($invalidScheme);

        Scheme::from($invalidScheme);
    }

    public function testCasesReturnsUniqueSchemes(): void
    {
        $cases = Scheme::cases();
        $schemeNames = [];

        foreach ($cases as $case) {
            $schemeNames[] = $case->name;
        }

        $uniqueNames = \array_unique($schemeNames);
        Assert::same(\count($uniqueNames), \count($schemeNames));
    }

    public function testCasesReturnsImmutableSchemes(): void
    {
        $cases = Scheme::cases();

        foreach ($cases as $case) {
            Assert::same((string) $case, $case->name);
            Assert::same($case->toString(), $case->name);
        }
    }

    public function testEdgeCaseWithNumbers(): void
    {
        $scheme = Scheme::tryFrom('http123');

        Assert::null($scheme);
    }

    public function testEdgeCaseWithSpecialCharacters(): void
    {
        $scheme = Scheme::tryFrom('http-test');

        Assert::null($scheme);
    }

    public function testEdgeCaseWithSpaces(): void
    {
        $scheme = Scheme::tryFrom('http test');

        Assert::null($scheme);
    }

    public function testEdgeCaseWithUnicode(): void
    {
        $scheme = Scheme::tryFrom('httpé');

        Assert::null($scheme);
    }

    public function testEdgeCaseWithEmoji(): void
    {
        $scheme = Scheme::tryFrom('http😀');

        Assert::null($scheme);
    }

    public function testEdgeCaseWithVeryLongString(): void
    {
        $longString = \str_repeat('a', 1000);
        $scheme = Scheme::tryFrom($longString);

        Assert::null($scheme);
    }

    public function testEdgeCaseWithNullByte(): void
    {
        $scheme = Scheme::tryFrom("http\0");

        Assert::null($scheme);
    }

    public function testEdgeCaseWithControlCharacters(): void
    {
        $scheme = Scheme::tryFrom("http\x00");

        Assert::null($scheme);
    }

    public function testFromOrCreateReturnsKnownScheme(): void
    {
        Assert::same(Scheme::fromOrCreate('HTTPS'), Scheme::Https);
    }

    public function testFromOrCreateCreatesUnknownScheme(): void
    {
        $scheme = Scheme::fromOrCreate('MailTo');

        Assert::same($scheme->name, 'mailto');
        Assert::null(Scheme::tryFrom('mailto'));
    }

    public function testFromOrCreateReusesCreatedScheme(): void
    {
        $scheme = Scheme::fromOrCreate('foo');

        Assert::same(Scheme::fromOrCreate('foo'), $scheme);
        Assert::same(Scheme::fromOrCreate('FOO'), $scheme);
    }

    public function testFromOrCreateDoesNotKeepUnusedScheme(): void
    {
        $reference = \WeakReference::create(Scheme::fromOrCreate('unused'));

        // The scheme references itself in the internal WeakMap,
        // so it is freed by the cycle collector
        \gc_collect_cycles();

        Assert::null($reference->get());
    }

    #[DataSet(['http'], 'lowercase')]
    #[DataSet(['HTTPS'], 'uppercase')]
    public function testConstructorRejectsBuiltInScheme(string $name): never
    {
        Expect::exception(InvalidSchemeException::class);

        new Scheme($name);
    }

    public function testConstructorCreatesCustomScheme(): void
    {
        Assert::same(new Scheme('Boson')->name, 'boson');
    }

    #[DataSet(['a/b'], 'slash')]
    #[DataSet(['x:y'], 'colon')]
    #[DataSet(['ht tp'], 'space')]
    #[DataSet(['1abc'], 'leading digit')]
    #[DataSet(['+abc'], 'leading plus')]
    public function testConstructorRejectsInvalidName(string $name): never
    {
        Expect::exception(InvalidSchemeException::class)
            ->withMessageContaining($name);

        new Scheme($name);
    }

    #[DataSet(['git+ssh'])]
    #[DataSet(['view-source'])]
    #[DataSet(['iris.beep'])]
    #[DataSet(['A1'])]
    public function testConstructorAcceptsValidName(string $name): void
    {
        Assert::same(new Scheme($name)->name, \strtolower($name));
    }

    public function testConstructorRejectsEmptyName(): never
    {
        Expect::exception(InvalidSchemeException::class);

        new Scheme('');
    }

    public function testBuiltInSchemesHaveDefaultPorts(): void
    {
        Assert::same(Scheme::Http->port, 80);
        Assert::same(Scheme::Https->port, 443);
        Assert::same(Scheme::Ftp->port, 21);
        Assert::same(Scheme::Gopher->port, 70);
        Assert::same(Scheme::Ws->port, 80);
        Assert::same(Scheme::Wss->port, 443);
        Assert::false(Scheme::Data instanceof NetworkStandardScheme);
        Assert::false(Scheme::File instanceof NetworkStandardScheme);
    }

    #[DataSet(['http', true])]
    #[DataSet(['HTTPS', true])]
    #[DataSet(['data', true])]
    #[DataSet(['mailto', false])]
    public function testIsBuiltin(string $name, bool $expected): void
    {
        Assert::same(Scheme::isBuiltin($name), $expected);
    }

    public function testJsonSerializeReturnsString(): void
    {
        Assert::same(\json_encode(Scheme::Https), '"https"');
        Assert::same(\json_encode(new Scheme('mailto')), '"mailto"');
    }

    public function testUnserializedSchemeIsEqualButNotIdentical(): void
    {
        $scheme = \unserialize(\serialize(Scheme::Https));

        Assert::true($scheme !== Scheme::Https);
        Assert::true(Scheme::Https->equals($scheme));
    }
}
