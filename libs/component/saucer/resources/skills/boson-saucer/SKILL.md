---
name: boson-saucer
description: Explains what the boson-php/saucer package is, the raw PHP FFI binding to the saucer webview C library with bundled native binaries. Use when code touches the Boson\Component\Saucer namespace (Saucer, SaucerInterface, SaucerTestingStub, Loader\LibraryDetector, WindowEvent, WebEvent, Policy), calls saucer_* functions from PHP, selects the native library file, or fakes the binding in tests.
---

# boson-saucer

`boson-php/saucer` is the low-level PHP FFI binding to the
[saucer](https://github.com/saucer/saucer) webview library, shipped together with
prebuilt native binaries. It exposes the C API one to one and adds no safety on top.

Application code normally uses `boson-php/runtime` (`Boson\Application`, windows and
webviews) instead, which installs this package as a dependency. Use it directly only
when a raw saucer call is needed.

## Install

```bash
composer require boson-php/saucer
```

Requires PHP `^8.4`. The FFI extension must be loaded and enabled at runtime,
otherwise the constructor throws.

## Create the binding

```php
use Boson\Component\Saucer\Saucer;

$saucer = Saucer::createFromGlobals();

echo $saucer->boson_version();
```

`createFromGlobals()` picks the bundled library for the current OS and CPU. To load a
library file of your own, pass its path:

```php
$saucer = new Saucer('/path/to/libboson.so');
```

The constructor checks the version reported by the library and throws a
`Boson\Component\Saucer\Exception\SaucerException` subclass for an unsupported one.
Pass `validateVersion: false` to skip the check.

Type-hint `Boson\Component\Saucer\SaucerInterface` in your own code, never the `Saucer`
class, so the binding can be replaced by the testing stub.

## Call a function

Every call is forwarded to the C function of the same name with the same arguments.
There are no wrappers and no objects, handles are `FFI\CData` pointers:

```php
$saucer->saucer_window_set_title($window, 'Hello');

if (!$saucer->saucer_window_visible($window)) {
    $saucer->saucer_window_show($window);
}
```

The available functions and types are declared in the C header embedded at the end of
`src/Saucer.php`.

## Constants

C enums are mirrored by final classes with `int` constants named exactly as in C:
`Launch`, `LoadTime`, `Policy`, `SchemeError`, `State`, `WebEvent`, `WebFrame`,
`WindowEdge`, `WindowEvent`. They are not PHP enums:

```php
use Boson\Component\Saucer\Policy;

return Policy::SAUCER_POLICY_BLOCK;
```

## Pick a library

`Boson\Component\Saucer\Loader\LibraryDetector` resolves the path of the bundled binary.
Override only the part you need:

```php
use Boson\Component\Saucer\Loader\LibraryDetector;

$detector = new LibraryDetector()
    ->withLocalDirectory(__DIR__ . '/bin');

$saucer = Saucer::createWithLibraryDetector($detector);
```

`$detector->name` is the file name, `$detector->directory` its directory and
`(string) $detector` the full path.

## Fake it in tests

`Boson\Component\Saucer\SaucerTestingStub` implements `SaucerInterface` and loads no
native library. Every call is dispatched to a handler registered by function name:

```php
use Boson\Component\Saucer\SaucerTestingStub;

$stub = new SaucerTestingStub();

// Handles every call
$stub->addDefaultMethod('saucer_window_visible', static fn(): bool => false);

// Handles the next call only, then falls back to the default one
$stub->onMethodCall('saucer_window_visible', static fn(): bool => true);

$stub->saucer_window_visible($window); // true
$stub->saucer_window_visible($window); // false
```

The handler receives the call arguments and its result is returned from the call. A
handler registered without a callable returns `null`.

## Gotchas

- A wrong pointer, a double free or a call on a freed handle crashes the PHP process
  without an exception. No PHP-level validation exists between your call and the C
  function.
- Bundled binaries: Windows x86_64, Linux x86_64 and aarch64, macOS universal. On
  another OS or CPU the detector throws when the library name is read, not when the
  detector is constructed.
- Inside a phar archive the detector looks for the library in the directory of the
  archive (plus the optional `withPharDirectory()` subdirectory), not in the package
  `bin` directory. Ship the binary alongside the phar.
- A stub call without a registered handler throws `\BadMethodCallException`, so register
  every function the code under test calls.
- `SaucerInterface` declares no `saucer_*` methods, calls go through `__call()`. A
  misspelled function name fails only at runtime.
- `Saucer` cannot be cloned or serialized, both throw `\LogicException`. Share the
  single instance.
