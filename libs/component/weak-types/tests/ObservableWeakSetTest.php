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
    }

    public function testWatchWithCallback(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $callbackCalled = false;

        $set->watch($object, function ($ref) use (&$callbackCalled, $object) {
            Assert::same($ref, $object);
            $callbackCalled = true;
        });

        unset($object);
        \gc_collect_cycles();

        Assert::true($callbackCalled);
    }

    public function testIterator(): void
    {
        $set = new ObservableWeakSet();
        $object1 = (object) [];
        $object2 = (object) [];

        $set->watch($object1, function () {});
        $set->watch($object2, function () {});

        $items = [];
        foreach ($set as $object) {
            $items[] = $object;
        }

        Assert::count($items, 2);
        Assert::same($items[0], $object1);
        Assert::same($items[1], $object2);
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

        $items = [];
        foreach ($set as $object) {
            $items[] = $object;
        }

        Assert::count($items, 1);
        Assert::same($items[0], $object2);
    }

    public function testWatchReturnsObject(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];

        $returnedObject = $set->watch($object, function () {});

        Assert::same($returnedObject, $object);
    }

    public function testMultipleWatchSameObject(): void
    {
        $set = new ObservableWeakSet();
        $object = (object) [];
        $callback1Called = false;
        $callback2Called = false;

        $set->watch($object, function () use (&$callback1Called) {
            $callback1Called = true;
        });
        $set->watch($object, function () use (&$callback2Called) {
            $callback2Called = true;
        });

        unset($object);
        \gc_collect_cycles();

        Assert::true($callback1Called);
        Assert::true($callback2Called);
    }
}
