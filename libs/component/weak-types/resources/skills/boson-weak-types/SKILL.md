---
name: boson-weak-types
description: Tracks objects weakly and runs a callback when they are released, using boson-php/weak-types. Use when cleanup must run after an object is garbage collected, when a native or external resource has to be freed together with its owner object, or when Boson\Component\WeakType\ObservableWeakSet or ObservableWeakMap appear.
---

# boson-weak-types

`boson-php/weak-types` adds what the native `\WeakMap` lacks: weak collections that
call a function when an entry is released.

## Install

```bash
composer require boson-php/weak-types
```

Requires PHP `^8.4`. The namespace is `Boson\Component\WeakType` (singular).

## Watch an object

`ObservableWeakSet` stores objects and calls the function when an object is released.
The callback receives that object:

```php
use Boson\Component\WeakType\ObservableWeakSet;

$set = new ObservableWeakSet();

$set->watch($window, function (Window $window): void {
    echo 'released';
});

unset($window);
\gc_collect_cycles(); // "released"
```

`watch()` returns the passed object, so it can wrap a creation expression:

```php
$window = $set->watch(new Window(), $onRelease);
```

## Tie a value to an object

`ObservableWeakMap` ties a value (an object too) to a key object. When the key is
released, the callback receives the value:

```php
use Boson\Component\WeakType\ObservableWeakMap;

$map = new ObservableWeakMap();

$map->watch($function, $memory, function (\FFI\CData $memory): void {
    \FFI::free($memory);
});

$map->find($function); // $memory, or null for an unknown key

unset($function); // the callback is called with $memory
```

`watch()` returns the key.

## Iterate and count

Both collections support `foreach` and `\count()` over the entries that are still
alive. The set yields the objects, the map yields key => value pairs:

```php
foreach ($map as $key => $value) {
    // ...
}

\count($set);
```

## Gotchas

- Entries are added with `watch()` only. There is no method to detach an entry or to
  clear a collection, an entry goes away together with its object.
- The callback is a `\Closure`, not any callable. Pass `$object->method(...)` or an
  anonymous function.
- Both keys and values are objects. Scalars and arrays cannot be stored.
- An object watched by `ObservableWeakSet` is released by the cycle collector, not by
  the last `unset()`. The callback runs on `\gc_collect_cycles()` or on an automatic
  collection, so do not rely on it running immediately.
- In `ObservableWeakMap` neither the value nor the callback may refer to the key,
  otherwise the key is released only by the cycle collector as well.
- Watching a key of `ObservableWeakMap` again replaces its entry, and the callback of
  the previous entry is called with the previous value.
- Destroying the collection itself calls the callbacks of all remaining entries. Keep
  the collection alive as long as the watched objects matter.
- A release callback runs during garbage collection, at an arbitrary point of the
  program. It must not throw.
