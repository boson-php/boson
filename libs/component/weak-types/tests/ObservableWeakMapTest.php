<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests;

use Boson\Component\WeakType\ObservableWeakMap;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ObservableWeakMapTest
{
    public function testCreateEmpty(): void
    {
        $map = new ObservableWeakMap();

        Assert::count($map, 0);
    }

    public function testWatchAndFind(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];

        $map->watch($key, $value, function () {});

        Assert::count($map, 1);
        Assert::same($map->find($key), $value);
    }

    public function testWatchWithCallback(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $callbackCalled = false;

        $map->watch($key, $value, function ($ref) use (&$callbackCalled, $value) {
            Assert::same($ref, $value);
            $callbackCalled = true;
        });

        unset($key);
        \gc_collect_cycles();

        Assert::true($callbackCalled);
    }

    public function testFindNonExistent(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];

        Assert::null($map->find($key));
    }

    public function testIterator(): void
    {
        $map = new ObservableWeakMap();
        $key1 = (object) [];
        $value1 = (object) [];
        $key2 = (object) [];
        $value2 = (object) [];

        $map->watch($key1, $value1, function () {});
        $map->watch($key2, $value2, function () {});

        $items = [];
        foreach ($map as $key => $value) {
            $items[] = [$key, $value];
        }

        Assert::count($items, 2);
        Assert::same($items[0][1], $value1);
        Assert::same($items[1][1], $value2);
    }

    public function testIteratorAfterKeyRemoval(): void
    {
        $map = new ObservableWeakMap();
        $key1 = (object) [];
        $value1 = (object) [];
        $key2 = (object) [];
        $value2 = (object) [];

        $map->watch($key1, $value1, function () {});
        $map->watch($key2, $value2, function () {});

        unset($key1);
        \gc_collect_cycles();

        $items = [];
        foreach ($map as $key => $value) {
            $items[] = [$key, $value];
        }

        Assert::count($items, 1);
        Assert::same($items[0][1], $value2);
    }

    public function testMultipleValuesForSameKey(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value1 = (object) [];
        $value2 = (object) [];

        $map->watch($key, $value1, function () {});
        $map->watch($key, $value2, function () {});

        Assert::count($map, 1);
        Assert::same($map->find($key), $value2);
    }

    public function testWatchReturnsKey(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];

        $returnedKey = $map->watch($key, $value, function () {});

        Assert::same($returnedKey, $key);
    }
}
