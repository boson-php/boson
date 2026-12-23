<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests;

use Boson\Component\WeakType\WeakSet;
use Testo\Assert;
use Testo\Test;

#[Test]
final class WeakSetTest
{
    public function testCreateEmpty(): void
    {
        $set = new WeakSet();

        Assert::count($set, 0);
    }

    public function testAttach(): void
    {
        $set = new WeakSet();
        $object = (object) [];

        Assert::same($set->attach($object), $object);
        Assert::true($set->has($object));
        Assert::count($set, 1);
    }

    public function testRepeatedAttachKeepsSingleEntry(): void
    {
        $set = new WeakSet();
        $object = (object) [];

        $set->attach($object);
        $set->attach($object);

        Assert::count($set, 1);
    }

    public function testHasMissingObject(): void
    {
        $set = new WeakSet();

        Assert::false($set->has((object) []));
    }

    public function testObjectIsNotKeptAlive(): void
    {
        $set = new WeakSet();
        $object = (object) [];

        $set->attach($object);

        // Released by the reference counting, no cycle collection is required
        unset($object);

        Assert::count($set, 0);
    }

    public function testDetach(): void
    {
        $set = new WeakSet();
        $object = (object) [];

        $set->attach($object);
        $set->detach($object);

        Assert::false($set->has($object));
        Assert::count($set, 0);
    }

    public function testDetachOfMissingObjectDoesNothing(): void
    {
        $set = new WeakSet();

        $set->detach((object) []);

        Assert::count($set, 0);
    }

    public function testClear(): void
    {
        $set = new WeakSet();
        $objects = [(object) [], (object) [], (object) []];

        foreach ($objects as $object) {
            $set->attach($object);
        }

        $set->clear();

        Assert::count($set, 0);
    }

    public function testIterator(): void
    {
        $set = new WeakSet();
        $object1 = (object) [];
        $object2 = (object) [];

        $set->attach($object1);
        $set->attach($object2);

        Assert::same(\iterator_to_array($set), [$object1, $object2]);
    }

    public function testDetachWhileIterating(): void
    {
        $set = new WeakSet();
        $objects = [(object) [], (object) [], (object) []];

        foreach ($objects as $object) {
            $set->attach($object);
        }

        $visited = 0;

        foreach ($set as $object) {
            $set->detach($object);
            ++$visited;
        }

        Assert::same($visited, 3);
        Assert::count($set, 0);
    }
}
