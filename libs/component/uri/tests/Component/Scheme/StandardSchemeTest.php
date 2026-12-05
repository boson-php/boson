<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Tests\Component\Scheme;

use Boson\Component\Uri\Component\Scheme\StandardScheme;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class StandardSchemeTest
{
    public function testConstructorWithNameOnly(): void
    {
        $scheme = new StandardScheme('custom');

        Assert::same($scheme->name, 'custom');
        Assert::same((string) $scheme, 'custom');
        Assert::same($scheme->toString(), 'custom');
        Assert::null($scheme->port);
    }

    public function testConstructorWithNameAndPort(): void
    {
        $scheme = new StandardScheme('custom', 8080);

        Assert::same($scheme->name, 'custom');
        Assert::same((string) $scheme, 'custom');
        Assert::same($scheme->toString(), 'custom');
        Assert::same($scheme->port, 8080);
    }

    public function testConstructorWithUpperCaseName(): void
    {
        $scheme = new StandardScheme('CUSTOM');

        Assert::same($scheme->name, 'custom');
        Assert::same((string) $scheme, 'custom');
        Assert::same($scheme->toString(), 'custom');
    }

    public function testConstructorWithMixedCaseName(): void
    {
        $scheme = new StandardScheme('CustomScheme');

        Assert::same($scheme->name, 'customscheme');
        Assert::same((string) $scheme, 'customscheme');
        Assert::same($scheme->toString(), 'customscheme');
    }

    public function testConstructorWithPortZero(): void
    {
        $scheme = new StandardScheme('custom', 0);

        Assert::same($scheme->name, 'custom');
        Assert::same($scheme->port, 0);
    }

    public function testConstructorWithPortMaxValue(): void
    {
        $scheme = new StandardScheme('custom', 65535);

        Assert::same($scheme->name, 'custom');
        Assert::same($scheme->port, 65535);
    }

    public function testEqualsWithSameInstance(): void
    {
        $scheme = new StandardScheme('custom', 8080);

        Assert::true($scheme->equals($scheme));
    }

    public function testEqualsWithIdenticalScheme(): void
    {
        $scheme1 = new StandardScheme('custom', 8080);
        $scheme2 = new StandardScheme('custom', 8080);

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testEqualsWithDifferentName(): void
    {
        $scheme1 = new StandardScheme('custom1', 8080);
        $scheme2 = new StandardScheme('custom2', 8080);

        Assert::false($scheme1->equals($scheme2));
        Assert::false($scheme2->equals($scheme1));
    }

    public function testEqualsWithDifferentPort(): void
    {
        $scheme1 = new StandardScheme('custom', 8080);
        $scheme2 = new StandardScheme('custom', 9090);

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testEqualsWithPortVsNoPort(): void
    {
        $scheme1 = new StandardScheme('custom', 8080);
        $scheme2 = new StandardScheme('custom');

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testEqualsWithCaseInsensitiveName(): void
    {
        $scheme1 = new StandardScheme('custom', 8080);
        $scheme2 = new StandardScheme('CUSTOM', 8080);

        Assert::true($scheme1->equals($scheme2));
        Assert::true($scheme2->equals($scheme1));
    }

    public function testEqualsWithDifferentTypes(): void
    {
        $scheme = new StandardScheme('custom', 8080);
        $other = 'not a scheme';

        Assert::false($scheme->equals($other));
    }

    public function testEqualsWithNull(): void
    {
        $scheme = new StandardScheme('custom', 8080);

        Assert::false($scheme->equals(null));
    }

    public function testImplementsSchemeInterface(): void
    {
        $scheme = new StandardScheme('custom', 8080);

        Assert::instanceOf($scheme, SchemeInterface::class);
    }

    public function testPropertiesAreReadonly(): void
    {
        $scheme = new StandardScheme('custom', 8080);

        Assert::same($scheme->name, 'custom');
        Assert::same($scheme->port, 8080);
    }

    public function testNamePropertyIsLowerCase(): void
    {
        $scheme = new StandardScheme('CUSTOM', 8080);

        Assert::same($scheme->name, 'custom');
    }

    public function testToStringReturnsLowerCase(): void
    {
        $scheme = new StandardScheme('CUSTOM', 8080);

        Assert::same((string) $scheme, 'custom');
        Assert::same($scheme->toString(), 'custom');
    }

    public function testEdgeCaseEmptyName(): void
    {
        $scheme = new StandardScheme('');

        Assert::same($scheme->name, '');
        Assert::same((string) $scheme, '');
        Assert::same($scheme->toString(), '');
        Assert::null($scheme->port);
    }

    public function testEdgeCaseEmptyNameWithPort(): void
    {
        $scheme = new StandardScheme('', 8080);

        Assert::same($scheme->name, '');
        Assert::same((string) $scheme, '');
        Assert::same($scheme->toString(), '');
        Assert::same($scheme->port, 8080);
    }

    public function testEdgeCaseNameWithSpecialCharacters(): void
    {
        $scheme = new StandardScheme('custom-scheme');

        Assert::same($scheme->name, 'custom-scheme');
        Assert::same((string) $scheme, 'custom-scheme');
        Assert::same($scheme->toString(), 'custom-scheme');
    }

    public function testEdgeCaseNameWithUnderscores(): void
    {
        $scheme = new StandardScheme('custom_scheme');

        Assert::same($scheme->name, 'custom_scheme');
        Assert::same((string) $scheme, 'custom_scheme');
        Assert::same($scheme->toString(), 'custom_scheme');
    }

    public function testEdgeCaseNameWithNumbers(): void
    {
        $scheme = new StandardScheme('custom123');

        Assert::same($scheme->name, 'custom123');
        Assert::same((string) $scheme, 'custom123');
        Assert::same($scheme->toString(), 'custom123');
    }

    public function testEdgeCaseNameWithPlusSign(): void
    {
        $scheme = new StandardScheme('custom+scheme');

        Assert::same($scheme->name, 'custom+scheme');
        Assert::same((string) $scheme, 'custom+scheme');
        Assert::same($scheme->toString(), 'custom+scheme');
    }

    public function testEdgeCaseNameWithPeriod(): void
    {
        $scheme = new StandardScheme('custom.scheme');

        Assert::same($scheme->name, 'custom.scheme');
        Assert::same((string) $scheme, 'custom.scheme');
        Assert::same($scheme->toString(), 'custom.scheme');
    }

    public function testEdgeCaseNameWithUnicode(): void
    {
        $scheme = new StandardScheme('customé');

        Assert::same($scheme->name, 'customé');
        Assert::same((string) $scheme, 'customé');
        Assert::same($scheme->toString(), 'customé');
    }

    public function testEdgeCaseNameWithEmoji(): void
    {
        $scheme = new StandardScheme('custom😀');

        Assert::same($scheme->name, 'custom😀');
        Assert::same((string) $scheme, 'custom😀');
        Assert::same($scheme->toString(), 'custom😀');
    }

    public function testEdgeCaseVeryLongName(): void
    {
        $longName = \str_repeat('a', 1000);
        $scheme = new StandardScheme($longName, 8080);

        Assert::same($scheme->name, $longName);
        Assert::same((string) $scheme, $longName);
        Assert::same($scheme->toString(), $longName);
        Assert::same($scheme->port, 8080);
    }

    public function testEdgeCaseNullByteInName(): void
    {
        $scheme = new StandardScheme("custom\0", 8080);

        Assert::same($scheme->name, "custom\0");
        Assert::same((string) $scheme, "custom\0");
        Assert::same($scheme->toString(), "custom\0");
        Assert::same($scheme->port, 8080);
    }

    public function testEdgeCaseControlCharactersInName(): void
    {
        $scheme = new StandardScheme("custom\x00\x01\x02", 8080);

        Assert::same($scheme->name, "custom\x00\x01\x02");
        Assert::same((string) $scheme, "custom\x00\x01\x02");
        Assert::same($scheme->toString(), "custom\x00\x01\x02");
        Assert::same($scheme->port, 8080);
    }

    public function testEdgeCaseNameWithSpaces(): void
    {
        $scheme = new StandardScheme('custom scheme');

        Assert::same($scheme->name, 'custom scheme');
        Assert::same((string) $scheme, 'custom scheme');
        Assert::same($scheme->toString(), 'custom scheme');
    }

    public function testEdgeCaseNameWithColon(): void
    {
        $scheme = new StandardScheme('custom:scheme');

        Assert::same($scheme->name, 'custom:scheme');
        Assert::same((string) $scheme, 'custom:scheme');
        Assert::same($scheme->toString(), 'custom:scheme');
    }

    public function testEdgeCaseNameWithAtSign(): void
    {
        $scheme = new StandardScheme('custom@scheme');

        Assert::same($scheme->name, 'custom@scheme');
        Assert::same((string) $scheme, 'custom@scheme');
        Assert::same($scheme->toString(), 'custom@scheme');
    }

    public function testEdgeCaseNameWithSlash(): void
    {
        $scheme = new StandardScheme('custom/scheme');

        Assert::same($scheme->name, 'custom/scheme');
        Assert::same((string) $scheme, 'custom/scheme');
        Assert::same($scheme->toString(), 'custom/scheme');
    }

    public function testEdgeCaseNameWithQuestionMark(): void
    {
        $scheme = new StandardScheme('custom?scheme');

        Assert::same($scheme->name, 'custom?scheme');
        Assert::same((string) $scheme, 'custom?scheme');
        Assert::same($scheme->toString(), 'custom?scheme');
    }

    public function testEdgeCaseNameWithHash(): void
    {
        $scheme = new StandardScheme('custom#scheme');

        Assert::same($scheme->name, 'custom#scheme');
        Assert::same((string) $scheme, 'custom#scheme');
        Assert::same($scheme->toString(), 'custom#scheme');
    }

    public function testEdgeCaseNameWithBrackets(): void
    {
        $scheme = new StandardScheme('custom[scheme]');

        Assert::same($scheme->name, 'custom[scheme]');
        Assert::same((string) $scheme, 'custom[scheme]');
        Assert::same($scheme->toString(), 'custom[scheme]');
    }

    public function testEdgeCaseNameWithBraces(): void
    {
        $scheme = new StandardScheme('custom{scheme}');

        Assert::same($scheme->name, 'custom{scheme}');
        Assert::same((string) $scheme, 'custom{scheme}');
        Assert::same($scheme->toString(), 'custom{scheme}');
    }

    public function testEdgeCaseNameWithParentheses(): void
    {
        $scheme = new StandardScheme('custom(scheme)');

        Assert::same($scheme->name, 'custom(scheme)');
        Assert::same((string) $scheme, 'custom(scheme)');
        Assert::same($scheme->toString(), 'custom(scheme)');
    }

    public function testEdgeCaseNameWithLessThan(): void
    {
        $scheme = new StandardScheme('custom<scheme');

        Assert::same($scheme->name, 'custom<scheme');
        Assert::same((string) $scheme, 'custom<scheme');
        Assert::same($scheme->toString(), 'custom<scheme');
    }

    public function testEdgeCaseNameWithGreaterThan(): void
    {
        $scheme = new StandardScheme('custom>scheme');

        Assert::same($scheme->name, 'custom>scheme');
        Assert::same((string) $scheme, 'custom>scheme');
        Assert::same($scheme->toString(), 'custom>scheme');
    }

    public function testEdgeCaseNameWithPipe(): void
    {
        $scheme = new StandardScheme('custom|scheme');

        Assert::same($scheme->name, 'custom|scheme');
        Assert::same((string) $scheme, 'custom|scheme');
        Assert::same($scheme->toString(), 'custom|scheme');
    }

    public function testEdgeCaseNameWithBackslash(): void
    {
        $scheme = new StandardScheme('custom\\scheme');

        Assert::same($scheme->name, 'custom\\scheme');
        Assert::same((string) $scheme, 'custom\\scheme');
        Assert::same($scheme->toString(), 'custom\\scheme');
    }

    public function testEdgeCaseNameWithCaret(): void
    {
        $scheme = new StandardScheme('custom^scheme');

        Assert::same($scheme->name, 'custom^scheme');
        Assert::same((string) $scheme, 'custom^scheme');
        Assert::same($scheme->toString(), 'custom^scheme');
    }

    public function testEdgeCaseNameWithTilde(): void
    {
        $scheme = new StandardScheme('custom~scheme');

        Assert::same($scheme->name, 'custom~scheme');
        Assert::same((string) $scheme, 'custom~scheme');
        Assert::same($scheme->toString(), 'custom~scheme');
    }

    public function testEdgeCaseNameWithSemicolon(): void
    {
        $scheme = new StandardScheme('custom;scheme');

        Assert::same($scheme->name, 'custom;scheme');
        Assert::same((string) $scheme, 'custom;scheme');
        Assert::same($scheme->toString(), 'custom;scheme');
    }

    public function testEdgeCaseNameWithComma(): void
    {
        $scheme = new StandardScheme('custom,scheme');

        Assert::same($scheme->name, 'custom,scheme');
        Assert::same((string) $scheme, 'custom,scheme');
        Assert::same($scheme->toString(), 'custom,scheme');
    }

    public function testEdgeCaseNameWithDollar(): void
    {
        $scheme = new StandardScheme('custom$scheme');

        Assert::same($scheme->name, 'custom$scheme');
        Assert::same((string) $scheme, 'custom$scheme');
        Assert::same($scheme->toString(), 'custom$scheme');
    }

    public function testEdgeCaseNameWithExclamation(): void
    {
        $scheme = new StandardScheme('custom!scheme');

        Assert::same($scheme->name, 'custom!scheme');
        Assert::same((string) $scheme, 'custom!scheme');
        Assert::same($scheme->toString(), 'custom!scheme');
    }

    public function testEdgeCaseNameWithAsterisk(): void
    {
        $scheme = new StandardScheme('custom*scheme');

        Assert::same($scheme->name, 'custom*scheme');
        Assert::same((string) $scheme, 'custom*scheme');
        Assert::same($scheme->toString(), 'custom*scheme');
    }

    public function testEdgeCaseNameWithSingleQuote(): void
    {
        $scheme = new StandardScheme("custom'scheme");

        Assert::same($scheme->name, "custom'scheme");
        Assert::same((string) $scheme, "custom'scheme");
        Assert::same($scheme->toString(), "custom'scheme");
    }

    public function testEdgeCaseNameWithDoubleQuote(): void
    {
        $scheme = new StandardScheme('custom"scheme');

        Assert::same($scheme->name, 'custom"scheme');
        Assert::same((string) $scheme, 'custom"scheme');
        Assert::same($scheme->toString(), 'custom"scheme');
    }

    public function testEdgeCaseNameWithPercent(): void
    {
        $scheme = new StandardScheme('custom%scheme');

        Assert::same($scheme->name, 'custom%scheme');
        Assert::same((string) $scheme, 'custom%scheme');
        Assert::same($scheme->toString(), 'custom%scheme');
    }

    public function testEdgeCaseNameWithAmpersand(): void
    {
        $scheme = new StandardScheme('custom&scheme');

        Assert::same($scheme->name, 'custom&scheme');
        Assert::same((string) $scheme, 'custom&scheme');
        Assert::same($scheme->toString(), 'custom&scheme');
    }

    public function testEdgeCaseNameWithEqualsSign(): void
    {
        $scheme = new StandardScheme('custom=scheme');

        Assert::same($scheme->name, 'custom=scheme');
        Assert::same((string) $scheme, 'custom=scheme');
        Assert::same($scheme->toString(), 'custom=scheme');
    }

    public function testEdgeCaseMultipleSpecialCharacters(): void
    {
        $scheme = new StandardScheme('custom-scheme+with.multiple@special#chars', 8080);

        Assert::same($scheme->name, 'custom-scheme+with.multiple@special#chars');
        Assert::same((string) $scheme, 'custom-scheme+with.multiple@special#chars');
        Assert::same($scheme->toString(), 'custom-scheme+with.multiple@special#chars');
        Assert::same($scheme->port, 8080);
    }
}
