---
name: boson-saucer
description: Explains how to use the boson-php/saucer package, the raw PHP FFI binding to the saucer webview C library. Use when code touches Boson\Component\Saucer classes (Saucer, SaucerInterface, SaucerTestingStub, LibraryLocator, WindowEvent, WebViewEvent, Policy), calls saucer_* functions from PHP, passes FFI CData pointers or callbacks to saucer, frees native handles, selects the native library, or fakes the binding in tests.
---

# boson-saucer

`boson-php/saucer` is the low-level PHP FFI binding to the [saucer](https://github.com/saucer/saucer) webview library, shipped together with prebuilt native binaries. It exposes the C API one to one and adds no safety on top. Application code normally goes through the Boson runtime instead. Use this package directly only when writing a runtime extension or when a raw saucer call is needed.

## Install

```bash
composer require boson-php/saucer
```

Requires PHP `^8.4` and `ext-ffi`. The `ffi.enable` ini directive must be on (`ffi.enable=1`). The value `preload` works under the CLI SAPI only. Otherwise the constructor throws `FFI\Env\Exception\EnvironmentException`.

Bundled binaries cover Windows x86_64, Linux x86_64 (GTK and Qt builds) and macOS (universal). PHP itself must be a 64-bit build.

## Create the binding

```php
use Boson\Component\Saucer\Saucer;

$saucer = Saucer::createFromGlobals();

echo $saucer->boson_version();
```

`createFromGlobals()` picks the bundled library for the running process. To load a library file of your own, pass its path:

```php
$saucer = new Saucer('/path/to/libboson.so');
```

The constructor checks that the file exists and that the library reports a supported version, and throws a `Boson\Component\Saucer\Exception\SaucerException` subclass otherwise. A file that exists but cannot be loaded (a missing system dependency such as WebKitGTK or Qt, a wrong architecture) fails with `FFI\Exception` instead. Pass `validateVersion: false` to skip the version check.

Type-hint `Boson\Component\Saucer\SaucerInterface` in your own code, never the `Saucer` class, so the binding can be replaced by the testing stub.

## Call a function

The method name equals the C function name, byte for byte, and the arguments go in the same order as in C. There are no wrappers and no objects: handles are `FFI\CData` pointers.

```php
$saucer->saucer_window_set_title($window, 'Hello');
$saucer->saucer_window_set_size($window, 800, 600);

if (!$saucer->saucer_window_visible($window)) {
    $saucer->saucer_window_show($window);
}
```

`const char *` parameters accept a PHP string, `const char *` results come back as a PHP string, `bool` and integer types map to `bool` and `int`. To find a function, read `SaucerInterface`: its docblocks narrow every `CData` to the expected handle type and every `int` to the expected constant class.

## Output parameters

Many getters return `void` and write into pointers. Allocate the values with `$saucer->new()` and pass their addresses:

```php
$width = $saucer->new('int');
$height = $saucer->new('int');

$saucer->saucer_window_size($window, \FFI::addr($width), \FFI::addr($height));

echo $width->cdata . 'x' . $height->cdata;
```

Text getters take a `char *` buffer and a `size_t *` length. Call once with a `null` buffer to get the length, then again with a buffer of that length:

```php
$size = $saucer->new('size_t');
$saucer->saucer_url_string($url, null, \FFI::addr($size));

$buffer = $saucer->new('char[' . $size->cdata . ']');
$saucer->saucer_url_string($url, $buffer, \FFI::addr($size));

$string = \FFI::string($buffer, $size->cdata);
```

Always pass the length to `\FFI::string()`: the text is not guaranteed to be NUL-terminated.

## Errors

Nothing here throws on a native failure. Fallible constructors take an `int *error` argument and return `null` on failure:

```php
$error = $saucer->new('int');
$url = $saucer->saucer_url_new_parse($input, \FFI::addr($error));

if ($url === null) {
    // $error->cdata holds the native error code
}
```

## Ownership and freeing

No handle is released automatically. Whatever is created by a `saucer_*_new*()` or `saucer_*_copy()` function must be released with the `saucer_*_free()` function of the same type, exactly once:

```php
$stash = $saucer->saucer_stash_new_from_str('hello');
$bytes = \FFI::string($saucer->saucer_stash_data($stash), $saucer->saucer_stash_size($stash));

$saucer->saucer_stash_free($stash);
```

Wrap a handle in an object that frees it in `__destruct()` when its lifetime follows a PHP object.

Pointers received as callback arguments (url, icon, navigation, permission request, strings) are valid only until the callback returns. To keep one, take a copy (`saucer_url_copy()`, `saucer_icon_copy()`, `saucer_permission_request_copy()`) and free that copy later. A navigation cannot be copied.

## Constants

C enums are mirrored by final classes with `int` constants named exactly as in C. They are not PHP enums:

```php
use Boson\Component\Saucer\ScriptTime;
use Boson\Component\Saucer\WindowDecoration;

$saucer->saucer_window_set_decorations($window, WindowDecoration::SAUCER_WINDOW_DECORATION_NONE);

$id = $saucer->saucer_webview_inject(
    webview: $webview,
    code: 'console.log(1)',
    type: ScriptTime::SAUCER_SCRIPT_TIME_READY,
    noFrames: true,
    clearable: true,
);
```

Available classes: `ApplicationEvent`, `WindowEvent`, `WebViewEvent`, `Policy`, `Status`, `State`, `ScriptTime`, `WindowDecoration`, `WindowEdge`, `PermissionType`, `SchemeError`, `Backend`. `WindowEdge` and `PermissionType` are bit flags: `saucer_permission_request_type()` may return several `PermissionType` values combined, so test it with `&`, not with `===`.

## Events and callbacks

`saucer_application_on()`, `saucer_window_on()`, `saucer_webview_on()` and their `*_once()` twins take the callback as `CData`, not as a closure. Each event has its own callback type declared in the C header and its PHP signature is documented on the event constant. Build the function pointer from that type:

```php
use Boson\Component\Saucer\Policy;
use Boson\Component\Saucer\WindowEvent;
use FFI\CData;

$holder = $saucer->new('saucer_window_event_close[1]');
$holder[0] = static fn(CData $window, ?CData $data): int => Policy::SAUCER_POLICY_ALLOW;

$id = $saucer->saucer_window_on(
    window: $window,
    event: WindowEvent::SAUCER_WINDOW_EVENT_CLOSE,
    callback: $holder[0],
    clearable: true,
    data: null,
);

$saucer->saucer_window_off($window, WindowEvent::SAUCER_WINDOW_EVENT_CLOSE, $id);
```

Callbacks returning `Policy` or `Status` must return one of those constants. `Policy::SAUCER_POLICY_BLOCK` cancels the action.

A few functions declare a typed callback and accept a PHP closure directly: `saucer_application_post()`, `saucer_application_run()`, `saucer_stash_new_lazy()`, `saucer_webview_handle_scheme()`.

## Pick a library

`Boson\Component\Saucer\Loader\LibraryLocator` resolves the path, `Boson\Component\Saucer\Loader\Library` is the enum of bundled builds. Override only the part you need:

```php
use Boson\Component\Saucer\Loader\Library;
use Boson\Component\Saucer\Loader\LibraryLocator;

$saucer = Saucer::createFromGlobals(new LibraryLocator(
    library: Library::LinuxQtX64,
    localDirectory: __DIR__ . '/bin',
));
```

`$locator->name`, `$locator->directory` and `$locator->pathname` expose the result. An unsupported OS or CPU fails with an exception when the name is read, not when the locator is constructed.

## Fake it in tests

`Boson\Component\Saucer\SaucerTestingStub` implements `SaucerInterface` and loads no native library. Every method is dispatched to a handler registered by method name:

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

- The handler receives the call arguments and its result is returned from the call.
- A call without a handler throws `\BadMethodCallException` naming the function, so register every function the code under test calls.
- A handler without a callable (`$stub->addDefaultMethod('saucer_window_show')`) returns `null`. That fits `void` and nullable methods only.
- A result of the wrong type throws `\TypeError`: a method returning `CData`, `int`, `bool` or `string` needs a handler returning exactly that. While the assertions are enabled (`zend.assertions=1`) the narrowed type of `SaucerInterface` is checked as well: a constant of the expected class, a non-negative identifier, a non-empty string.
- `new()` and `cast()` are stubbed too and need handlers returning `CData`.

A throwaway `CData` for handles and results needs no library: `\FFI::cdef()->new('int')`.

## Gotchas

- Create the application (`saucer_application_new()`) before anything else. `saucer_icon_new_from_file()` called without an application crashes the PHP process, whether the file exists or not (seen on Windows).
- `saucer_icon_new_from_file()` returns `null` for a missing file and may leave the error code at `0`, so check the result, not the code.
- An event identifier that is not declared in the event constant classes terminates the process. Pass only the constants.
- `Status` constants are named `SAUCER_STATE_HANDLED` and `SAUCER_STATE_UNHANDLED`, sharing the prefix with `State` (`SAUCER_STATE_STARTED`, `SAUCER_STATE_FINISHED`). Take them from the right class.
- A NULL pointer result or callback argument arrives as PHP `null`, never as a null `CData`. Nullable return types in `SaucerInterface` are real.
- Inside a phar archive the locator looks for the library next to the archive (plus the optional `pharDirectory`), not in the package `bin` directory. Ship the binary alongside the phar.
- `Saucer` cannot be cloned or serialized, both throw `\LogicException`. Share the single instance.
- A wrong pointer, a double free or a call on a freed handle crashes the PHP process without an exception. No PHP-level validation exists between your call and the C function.
- `$saucer->new()` and `$saucer->cast()` resolve types against the saucer header, so its typedef names (`saucer_window_event_resize`, `size_t`, `uint8_t`) are usable there.
