<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Standard;

use Boson\Component\OsInfo\Standard\BuiltinStandard;
use Boson\Component\OsInfo\StandardInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class BuiltinStandardTest
{
    public function testConstructorWithNameOnly(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::same($standard->name, 'TestStandard');
        Assert::null($standard->parent);
    }

    public function testConstructorWithNameAndParent(): void
    {
        $parent = new BuiltinStandard('ParentStandard');
        $standard = new BuiltinStandard('TestStandard', $parent);

        Assert::same($standard->name, 'TestStandard');
        Assert::same($standard->parent, $parent);
    }

    public function testIsWithSameStandard(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::true($standard->is($standard));
    }

    public function testIsWithDifferentStandard(): void
    {
        $standard1 = new BuiltinStandard('TestStandard1');
        $standard2 = new BuiltinStandard('TestStandard2');

        Assert::false($standard1->is($standard2));
    }

    public function testIsWithParentStandard(): void
    {
        $parent = new BuiltinStandard('ParentStandard');
        $child = new BuiltinStandard('ChildStandard', $parent);

        Assert::true($child->is($parent));
        Assert::false($parent->is($child));
    }

    public function testIsWithGrandparentStandard(): void
    {
        $grandparent = new BuiltinStandard('GrandparentStandard');
        $parent = new BuiltinStandard('ParentStandard', $grandparent);
        $child = new BuiltinStandard('ChildStandard', $parent);

        Assert::true($child->is($grandparent));
        Assert::true($child->is($parent));
        Assert::false($grandparent->is($child));
        Assert::false($parent->is($child));
    }

    public function testEqualsWithSameInstance(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::true($standard->equals($standard));
    }

    public function testEqualsWithDifferentInstanceSameName(): void
    {
        $standard1 = new BuiltinStandard('TestStandard');
        $standard2 = new BuiltinStandard('TestStandard');

        Assert::true($standard1->equals($standard2));
    }

    public function testEqualsWithDifferentInstanceDifferentName(): void
    {
        $standard1 = new BuiltinStandard('TestStandard1');
        $standard2 = new BuiltinStandard('TestStandard2');

        Assert::false($standard1->equals($standard2));
    }

    public function testEqualsWithNonStandardInterface(): void
    {
        $standard = new BuiltinStandard('TestStandard');
        $other = new \stdClass();

        Assert::false($standard->equals($other));
    }

    public function testToString(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::same($standard->toString(), 'TestStandard');
    }

    public function testMagicToString(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::same((string) $standard, 'TestStandard');
    }

    public function testImplementsStandardInterface(): void
    {
        $standard = new BuiltinStandard('TestStandard');

        Assert::instanceOf($standard, StandardInterface::class);
    }
}
