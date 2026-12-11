<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Standard;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class StandardTest
{
    public function testTryFromWithValidValues(): void
    {
        Assert::same(Standard::tryFrom('posix'), Standard::Posix);
    }

    public function testTryFromWithCaseInsensitiveValues(): void
    {
        Assert::same(Standard::tryFrom('POSIX'), Standard::Posix);
        Assert::same(Standard::tryFrom('Posix'), Standard::Posix);
    }

    public function testTryFromWithInvalidValues(): void
    {
        Assert::null(Standard::tryFrom('invalid'));
        Assert::null(Standard::tryFrom(''));
        Assert::null(Standard::tryFrom('pos'));
    }

    public function testFromWithValidValues(): void
    {
        Assert::same(Standard::from('posix'), Standard::Posix);
    }

    public function testFromWithInvalidValuesThrowsValueError(): void
    {
        Expect::exception(\ValueError::class)
            ->withMessage('"invalid" is not a valid backing value for enum-like Boson\Component\OsInfo\Standard');

        Standard::from('invalid');
    }

    public function testCasesReturnsAllStandards(): void
    {
        Assert::same(Standard::cases(), [Standard::Posix]);
    }

    public function testStandardName(): void
    {
        Assert::same(Standard::Posix->name, 'POSIX');
    }

    public function testStandardParent(): void
    {
        Assert::null(Standard::Posix->parent);
    }

    public function testStandardIsSelf(): void
    {
        Assert::true(Standard::Posix->is(Standard::Posix));
    }
}
