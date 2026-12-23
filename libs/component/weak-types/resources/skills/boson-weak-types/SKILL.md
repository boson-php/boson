---
name: boson-weak-types
description: Holds objects and callbacks without keeping them alive using boson-php/weak-types. Use when breaking reference cycles, storing listeners or callbacks that must not prevent garbage collection, running cleanup when an object is destroyed, or when WeakClosure, WeakSet, ObservableWeakSet or ObservableWeakMap appear.
---

# boson-weak-types

`boson-php/weak-types` adds what the native `\WeakReference` and `\WeakMap` lack: a
closure that does not keep its `$this` alive, a weak set of objects, and weak collections
that call a function when an entry is released.

## Install

```bash
composer require boson-php/weak-types
```

Requires PHP 8.4+. The namespace is `Boson\Component\WeakType` (singular).

## Weak closure

A closure created from a method or one that uses `$this` keeps the object alive.
`WeakClosure` refers to the object weakly:

```php
use Boson\Component\WeakType\WeakClosure;

$close = WeakClosure::create($window->close(...)); // a regular \Closure

$close(); // calls $window->close()

unset($window);

$close(); // throws ObjectReleasedException
```

`WeakClosure::from()` returns the `WeakClosure` object itself, which is callable too,
`->toClosure()` converts it to a `\Closure`. Use `create()` when a `\Closure` type is
required.

## Weak set

```php
use Boson\Component\WeakType\WeakSet;

$set = new WeakSet();

$set->attach($window);

$set->has($window); // true

unset($window);

\count($set); // 0
```

Methods: `attach()`, `has()`, `detach()`, `clear()`, plus `foreach` and `\count()`.

## Run cleanup on release

`ObservableWeakSet` calls the function when the object is detached, collected or the set
is destroyed:

```php
use Boson\Component\WeakType\ObservableWeakSet;

$set = new ObservableWeakSet();

$set->watch($window, function (Window $window): void {
    echo 'released';
});

$set->detach($window); // "released"
```

`ObservableWeakMap` ties a value to a key object and releases the value along with the key:

```php
use Boson\Component\WeakType\ObservableWeakMap;

$map = new ObservableWeakMap();

$map->watch($function, $memory, function (\FFI\CData $memory): void {
    \FFI::free($memory);
});

$map->find($function); // $memory, or null for an unknown key

unset($function); // the memory is freed
```

The callback of the set receives the object, the callback of the map receives the value.

## Gotchas

- Only the bound `$this` of a `WeakClosure` is weak. Variables captured by `use` are
  still held strongly.
- `WeakClosure` throws `InvalidClosureException` for a bound closure that has
  by-reference parameters, returns by reference, captures a variable by reference, or
  is anonymous and has `static` variables. A closure without `$this` (a static closure,
  a function) is accepted as is and never throws on a call.
- The reflection of a weak closure does not show the original signature, so do not pass
  it to code that inspects parameters.
- `toClosure()` returns a new closure on each call, do not compare the results by identity.
- In `ObservableWeakMap` neither the value nor the callback may refer to the key,
  otherwise the key is released only by the cycle collector. The same applies to a
  callback of `ObservableWeakSet` that captures the watched object.
- A release callback must not throw and must not store the released object. Its timing
  depends on the garbage collector.
- In `ObservableWeakMap` watching the same key with another value releases the previous
  value. Watching the same key and value again adds one more callback.
- The observable collections add entries with `watch()`, they have no `attach()`.
