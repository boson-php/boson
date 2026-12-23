<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests;

use Boson\Component\WeakType\ObservableWeakSet;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ObservableWeakSetTest
{
    public function testCreateEmpty(): void
    {
        $set = new ObservableWeakSet();

        Assert::count($set, 0);
    }

    public function testWatch(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];

        $set->watch($object, function () {});

        Assert::count($set, 1);
        Assert::true($set->has($object));
    }

    public function testHasMissingObject(): void
    {
        $set = new ObservableWeakSet();

        Assert::false($set->has((object) []));
    }

    public function testDetachedObjectIsMissing(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];

        $set->watch($object, function () {});
        $set->detach($object);

        Assert::false($set->has($object));
    }

    public function testWatchReturnsObject(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];

        Assert::same($set->watch($object, function () {}), $object);
    }

    public function testGarbageCollectionReleasesObject(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $id = \spl_object_id($object);
        $released = null;

        $set->watch($object, function (object $ref) use (&$released) {
            $released = \spl_object_id($ref);
        });

        unset($object);
        \gc_collect_cycles();

        Assert::same($released, $id);
        Assert::count($set, 0);
    }

    public function testDetachReleasesObject(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $released = null;

        $set->watch($object, function (object $ref) use (&$released) {
            $released = $ref;
        });

        $set->detach($object);

        Assert::same($released, $object);
        Assert::count($set, 0);
    }

    public function testDetachOfMissingObjectDoesNothing(): void
    {
        $set = new ObservableWeakSet();

        $set->detach((object) []);

        Assert::count($set, 0);
    }

    public function testClearReleasesObjects(): void
    {
        $set = new ObservableWeakSet();
        $objects = [(object) [], (object) [], (object) []];
        $released = [];

        foreach ($objects as $object) {
            $set->watch($object, function (object $ref) use (&$released) {
                $released[] = $ref;
            });
        }

        $set->clear();

        Assert::same($released, $objects);
        Assert::count($set, 0);
    }

    public function testDestructionReleasesObjects(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $released = false;

        $set->watch($object, function () use (&$released) {
            $released = true;
        });

        unset($set);

        Assert::true($released);
    }

    public function testRepeatedWatchAddsCallback(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $calls = [];

        $set->watch($object, function () use (&$calls) {
            $calls[] = 1;
        });
        $set->watch($object, function () use (&$calls) {
            $calls[] = 2;
        });

        Assert::same($calls, []);
        Assert::count($set, 1);

        unset($object);
        \gc_collect_cycles();

        Assert::same($calls, [1, 2]);
    }

    public function testFailedCallbackDoesNotPreventOthers(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $error = null;
        $released = false;

        $set->watch($object, function () {
            throw new \RuntimeException('first');
        });
        $set->watch($object, function () use (&$released) {
            $released = true;
        });

        try {
            $set->detach($object);
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }

        Assert::same($error, 'first');
        Assert::true($released);
    }

    public function testFailedCallbackDoesNotPreventClear(): void
    {
        $set = new ObservableWeakSet();
        $objects = [(object) [], (object) [], (object) []];
        $error = null;
        $released = 0;

        $set->watch($objects[0], function () {
            throw new \RuntimeException('first');
        });
        $set->watch($objects[1], function () use (&$released) {
            ++$released;
        });
        $set->watch($objects[2], function () use (&$released) {
            ++$released;
        });

        try {
            $set->clear();
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }

        Assert::same($error, 'first');
        Assert::same($released, 2);
        Assert::count($set, 0);
    }

    public function testIterator(): void
    {
        $set = new ObservableWeakSet();
        $object1 = (object) [];
        $object2 = (object) [];

        $set->watch($object1, function () {});
        $set->watch($object2, function () {});

        Assert::same(\iterator_to_array($set), [$object1, $object2]);
    }

    public function testIteratorAfterObjectRemoval(): void
    {
        $set = new ObservableWeakSet();
        $object1 = (object) [];
        $object2 = (object) [];

        $set->watch($object1, function () {});
        $set->watch($object2, function () {});

        unset($object1);
        \gc_collect_cycles();

        Assert::same(\iterator_to_array($set), [$object2]);
    }

    public function testDetachWhileIterating(): void
    {
        $set = new ObservableWeakSet();
        $objects = [(object) [], (object) [], (object) []];

        foreach ($objects as $object) {
            $set->watch($object, function () {});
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
