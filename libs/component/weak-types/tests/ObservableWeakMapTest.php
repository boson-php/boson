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
        Assert::true($map->has($key));
        Assert::same($map->find($key), $value);
    }

    public function testWatchReturnsKey(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];

        Assert::same($map->watch($key, (object) [], function () {}), $key);
    }

    public function testFindMissingKey(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];

        Assert::false($map->has($key));
        Assert::null($map->find($key));
    }

    public function testKeyReleaseReleasesValue(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $released = null;

        $map->watch($key, $value, function (object $ref) use (&$released) {
            $released = $ref;
        });

        // The value does not refer to the key, so no cycle collection is required
        unset($key);

        Assert::same($released, $value);
        Assert::count($map, 0);
    }

    public function testDetachReleasesValue(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $released = null;

        $map->watch($key, $value, function (object $ref) use (&$released) {
            $released = $ref;
        });

        $map->detach($key);

        Assert::same($released, $value);
        Assert::false($map->has($key));
    }

    public function testClearReleasesValues(): void
    {
        $map = new ObservableWeakMap();
        $keys = [(object) [], (object) [], (object) []];
        $values = [(object) [], (object) [], (object) []];
        $released = [];

        foreach ($keys as $index => $key) {
            $map->watch($key, $values[$index], function (object $ref) use (&$released) {
                $released[] = $ref;
            });
        }

        $map->clear();

        Assert::same($released, $values);
        Assert::count($map, 0);
    }

    public function testDestructionReleasesValues(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $released = false;

        $map->watch($key, (object) [], function () use (&$released) {
            $released = true;
        });

        unset($map);

        Assert::true($released);
    }

    public function testAnotherValueReleasesPrevious(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value1 = (object) [];
        $value2 = (object) [];
        $released = [];

        $map->watch($key, $value1, function (object $ref) use (&$released) {
            $released[] = $ref;
        });
        $map->watch($key, $value2, function (object $ref) use (&$released) {
            $released[] = $ref;
        });

        Assert::same($released, [$value1]);
        Assert::count($map, 1);
        Assert::same($map->find($key), $value2);
    }

    public function testSameValueAddsCallback(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $calls = [];

        $map->watch($key, $value, function () use (&$calls) {
            $calls[] = 1;
        });
        $map->watch($key, $value, function () use (&$calls) {
            $calls[] = 2;
        });

        Assert::same($calls, []);

        $map->detach($key);

        Assert::same($calls, [1, 2]);
    }

    public function testFailedCallbackDoesNotPreventOthers(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $error = null;
        $released = false;

        $map->watch($key, $value, function () {
            throw new \RuntimeException('first');
        });
        $map->watch($key, $value, function () use (&$released) {
            $released = true;
        });

        try {
            $map->detach($key);
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }

        Assert::same($error, 'first');
        Assert::true($released);
    }

    public function testFailedCallbackDoesNotPreventClear(): void
    {
        $map = new ObservableWeakMap();
        $keys = [(object) [], (object) [], (object) []];
        $error = null;
        $released = 0;

        $map->watch($keys[0], (object) [], function () {
            throw new \RuntimeException('first');
        });
        $map->watch($keys[1], (object) [], function () use (&$released) {
            ++$released;
        });
        $map->watch($keys[2], (object) [], function () use (&$released) {
            ++$released;
        });

        try {
            $map->clear();
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }

        Assert::same($error, 'first');
        Assert::same($released, 2);
        Assert::count($map, 0);
    }

    public function testFailedReplacementKeepsNewValueWatched(): void
    {
        $map = new ObservableWeakMap();
        $key = (object) [];
        $value = (object) [];
        $error = null;
        $released = null;

        $map->watch($key, (object) [], function () {
            throw new \RuntimeException('previous');
        });

        try {
            $map->watch($key, $value, function (object $ref) use (&$released) {
                $released = $ref;
            });
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }

        Assert::same($error, 'previous');
        Assert::same($map->find($key), $value);

        $map->detach($key);

        Assert::same($released, $value);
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

        Assert::same($items, [[$key1, $value1], [$key2, $value2]]);
    }

    public function testIteratorAfterKeyRemoval(): void
    {
        $map = new ObservableWeakMap();
        $key1 = (object) [];
        $key2 = (object) [];
        $value2 = (object) [];

        $map->watch($key1, (object) [], function () {});
        $map->watch($key2, $value2, function () {});

        unset($key1);

        $items = [];

        foreach ($map as $key => $value) {
            $items[] = [$key, $value];
        }

        Assert::same($items, [[$key2, $value2]]);
    }

    public function testDetachWhileIterating(): void
    {
        $map = new ObservableWeakMap();
        $keys = [(object) [], (object) [], (object) []];

        foreach ($keys as $key) {
            $map->watch($key, (object) [], function () {});
        }

        $visited = 0;

        foreach ($map as $key => $_) {
            $map->detach($key);
            ++$visited;
        }

        Assert::same($visited, 3);
        Assert::count($map, 0);
    }
}
