<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Exception\InvalidFamilyException;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class FamilyTest
{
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

    public function testCasesReturnsAllFamilies(): void
    {
        Assert::same(Family::cases(), [
            Family::Windows,
            Family::Unix,
            Family::Linux,
            Family::BSD,
            Family::Solaris,
            Family::Darwin,
        ]);
    }

    public function testCustomFamilyInheritsParent(): void
    {
        $custom = new Family('Android', Family::Linux);

        Assert::same($custom->name, 'Android');
        Assert::true($custom->is(Family::Linux));
        Assert::true($custom->is(Family::Unix));
        Assert::false($custom->is(Family::Windows));
        Assert::false(Family::Linux->is($custom));
    }

    public function testCreateFromGlobalsReturnsSameInstanceOnSubsequentCalls(): void
    {
        $family1 = Family::createFromGlobals();
        $family2 = Family::createFromGlobals();

        Assert::same($family2, $family1);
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

    public function testCustomFamilyCannotBeBuiltin(): void
    {
        Expect::exception(InvalidFamilyException::class);

        new Family('linux');
    }

    public function testCustomFamilyNameIsCaseInsensitive(): void
    {
        Assert::true(new Family('Haiku')->equals(new Family('haiku')));
        Assert::false(new Family('Haiku')->equals(new Family('Plan9')));
    }

    public function testIsBuiltin(): void
    {
        Assert::true(Family::isBuiltin('Linux'));
        Assert::true(Family::isBuiltin('linux'));
        Assert::false(Family::isBuiltin('Haiku'));
    }

    public function testUnusedCustomFamilyIsNotKept(): void
    {
        $reference = \WeakReference::create(Family::of('Unused'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testCustomFamilyIsCreatedOnce(): void
    {
        $custom = Family::of('Haiku');

        Assert::same($custom->name, 'Haiku');
        Assert::same(Family::of('haiku'), $custom);
        Assert::same(Family::of($custom), $custom);
        Assert::same(Family::of('linux'), Family::Linux);
        Assert::same(Family::of(Family::Darwin), Family::Darwin);
    }
}
