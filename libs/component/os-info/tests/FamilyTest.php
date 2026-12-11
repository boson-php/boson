<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class FamilyTest
{
    public function testConstantsAreDefined(): void
    {
        Assert::instanceOf(Family::Windows, FamilyInterface::class);
        Assert::instanceOf(Family::Linux, FamilyInterface::class);
        Assert::instanceOf(Family::Unix, FamilyInterface::class);
        Assert::instanceOf(Family::BSD, FamilyInterface::class);
        Assert::instanceOf(Family::Solaris, FamilyInterface::class);
        Assert::instanceOf(Family::Darwin, FamilyInterface::class);
    }

    public function testTryFromWithValidValues(): void
    {
        Assert::same(Family::tryFrom('windows'), Family::Windows);
        Assert::same(Family::tryFrom('linux'), Family::Linux);
        Assert::same(Family::tryFrom('unix'), Family::Unix);
        Assert::same(Family::tryFrom('bsd'), Family::BSD);
        Assert::same(Family::tryFrom('solaris'), Family::Solaris);
        Assert::same(Family::tryFrom('darwin'), Family::Darwin);
    }

    public function testTryFromWithCaseInsensitiveValues(): void
    {
        Assert::same(Family::tryFrom('WINDOWS'), Family::Windows);
        Assert::same(Family::tryFrom('Linux'), Family::Linux);
        Assert::same(Family::tryFrom('Unix'), Family::Unix);
        Assert::same(Family::tryFrom('BSD'), Family::BSD);
        Assert::same(Family::tryFrom('SOLARIS'), Family::Solaris);
        Assert::same(Family::tryFrom('Darwin'), Family::Darwin);
    }

    public function testTryFromWithInvalidValues(): void
    {
        Assert::null(Family::tryFrom('invalid'));
        Assert::null(Family::tryFrom(''));
        Assert::null(Family::tryFrom('win'));
        Assert::null(Family::tryFrom('lin'));
    }

    public function testFromWithValidValues(): void
    {
        Assert::same(Family::from('windows'), Family::Windows);
        Assert::same(Family::from('linux'), Family::Linux);
        Assert::same(Family::from('unix'), Family::Unix);
        Assert::same(Family::from('bsd'), Family::BSD);
        Assert::same(Family::from('solaris'), Family::Solaris);
        Assert::same(Family::from('darwin'), Family::Darwin);
    }

    public function testFromWithInvalidValuesThrowsValueError(): void
    {
        Expect::exception(\ValueError::class)
            ->withMessage('"invalid" is not a valid backing value for enum-like Boson\Component\OsInfo\Family');

        Family::from('invalid');
    }

    public function testFromWithEmptyStringThrowsValueError(): void
    {
        Expect::exception(\ValueError::class)
            ->withMessage('"" is not a valid backing value for enum-like Boson\Component\OsInfo\Family');

        Family::from('');
    }

    public function testCasesReturnsAllFamilies(): void
    {
        $cases = Family::cases();

        Assert::count($cases, 6);
        Assert::contains($cases, Family::Windows);
        Assert::contains($cases, Family::Linux);
        Assert::contains($cases, Family::Unix);
        Assert::contains($cases, Family::BSD);
        Assert::contains($cases, Family::Solaris);
        Assert::contains($cases, Family::Darwin);
    }

    public function testCasesReturnsUniqueInstances(): void
    {
        $cases = Family::cases();

        Assert::same(\array_unique($cases, \SORT_REGULAR), $cases);
    }

    public function testCreateFromGlobalsReturnsFamilyInterface(): void
    {
        $family = Family::createFromGlobals();

        Assert::instanceOf($family, FamilyInterface::class);
    }

    public function testCreateFromGlobalsReturnsSameInstanceOnSubsequentCalls(): void
    {
        $family1 = Family::createFromGlobals();
        $family2 = Family::createFromGlobals();

        Assert::same($family2, $family1);
    }

    public function testCreateFromGlobalsReturnsValidFamily(): void
    {
        $family = Family::createFromGlobals();

        Assert::notBlank($family->name);
        Assert::instanceOf($family, FamilyInterface::class);
    }

    public function testFamilyHierarchy(): void
    {
        // Linux is a descendant of Unix
        Assert::true(Family::Linux->is(Family::Unix));

        // BSD is a descendant of Unix
        Assert::true(Family::BSD->is(Family::Unix));

        // Solaris is a System V descendant of Unix, not BSD
        Assert::false(Family::Solaris->is(Family::BSD));
        Assert::true(Family::Solaris->is(Family::Unix));

        // Darwin is a descendant of BSD and Unix
        Assert::true(Family::Darwin->is(Family::BSD));
        Assert::true(Family::Darwin->is(Family::Unix));

        // Windows is not a descendant of Unix
        Assert::false(Family::Windows->is(Family::Unix));

        // Unix is not a descendant of Linux
        Assert::false(Family::Unix->is(Family::Linux));
    }

    public function testFamilyNames(): void
    {
        Assert::same(Family::Windows->name, 'Windows');
        Assert::same(Family::Linux->name, 'Linux');
        Assert::same(Family::Unix->name, 'Unix');
        Assert::same(Family::BSD->name, 'BSD');
        Assert::same(Family::Solaris->name, 'Solaris');
        Assert::same(Family::Darwin->name, 'Darwin');
    }

    public function testFamilyParents(): void
    {
        Assert::null(Family::Windows->parent);
        Assert::null(Family::Unix->parent);
        Assert::same(Family::Linux->parent, Family::Unix);
        Assert::same(Family::BSD->parent, Family::Unix);
        Assert::same(Family::Solaris->parent, Family::Unix);
        Assert::same(Family::Darwin->parent, Family::BSD);
    }

    public function testCustomFamilyWithBuiltinNameHasBuiltinParents(): void
    {
        $custom = new Family('Linux');

        Assert::true($custom->equals(Family::Linux));
        Assert::true($custom->is(Family::Linux));
        Assert::true($custom->is(Family::Unix));
        Assert::false($custom->is(Family::Windows));
    }

    /**
     * The name is case-insensitive like in the {@see Family::tryFrom()}.
     */
    public function testCustomFamilyNameIsCaseInsensitive(): void
    {
        $custom = new Family('linux');

        Assert::true($custom->equals(Family::Linux));
        Assert::true($custom->is(Family::Linux));
        Assert::true($custom->is(Family::Unix));
    }
}
