---
name: boson-os-info
description: Explains how to detect the current operating system and its family in PHP with the boson-php/os-info package (namespace Boson\Component\OsInfo, classes OperatingSystem, Family, FamilyInterface, Standard). Use when code needs the OS name, version, codename or edition, has to branch on Windows, Linux, macOS (Darwin), BSD, Solaris or Unix-like systems, checks POSIX support, or is about to compare PHP_OS_FAMILY or PHP_OS by hand.
---

# boson-os-info

`boson-php/os-info` detects the operating system the PHP process runs on: its
family (Windows, Linux, Darwin, ...), name, version, codename, edition and the
supported standards. Families form a hierarchy, so "any Unix-like system" is
one check.

## Install

```bash
composer require boson-php/os-info
```

Requires PHP `^8.4`, `ext-pcre` and `ext-ffi`.

## Detect the current OS

```php
use Boson\Component\OsInfo\OperatingSystem;

$os = OperatingSystem::createFromGlobals();

echo $os->family;   // "Windows" (a FamilyInterface, castable to string)
echo $os->name;     // "Windows 11 Pro"
echo $os->version;  // "10.0.26300"
echo $os->codename; // "26H2"
echo $os->edition;  // "Professional"
```

All of them are readonly properties, there are no getters. `name` and
`version` are always non-empty strings, `codename` and `edition` are `?string`.

## Detect only the family

When only the kind of the system matters, skip the full detection:

```php
use Boson\Component\OsInfo\Family;

$family = Family::createFromGlobals(); // FamilyInterface

echo $family->name;           // "Linux"
echo $family->parent?->name;  // "Unix", parent is null for a root family
```

## Check the family

Predefined families are the constants `Family::Windows`, `Family::Linux`,
`Family::Unix`, `Family::BSD`, `Family::Solaris` and `Family::Darwin`
(macOS is `Darwin`). Their hierarchy:

```
Windows
Unix
├── Linux
└── BSD
    ├── Solaris
    └── Darwin
```

Use `is()` for an "is this family or its descendant" check. This is what
platform branching almost always needs:

```php
$family->is(Family::Windows); // Windows only
$family->is(Family::Unix);    // Linux, BSD, Solaris, Darwin and Unix itself
$family->is(Family::BSD);     // BSD, Solaris and Darwin (macOS)

Family::Darwin->is(Family::Unix); // true
Family::Unix->is(Family::Darwin); // false
```

Use `===` only for an exact match that must exclude descendants:

```php
if ($family === Family::BSD) {
    // BSD itself, NOT macOS
}
```

## Convert names to families

`Family` is enum-like (a class with typed constants, not a native `enum`).
Name lookup is case-insensitive.

```php
Family::from('LINUX');     // Family::Linux
Family::from('wtf');       // throws \ValueError
Family::tryFrom('wtf');    // null
Family::cases();           // [Windows, Unix, Linux, BSD, Solaris, Darwin]
```

A custom family may be declared with a parent to join the hierarchy:

```php
$android = new Family('Android', Family::Linux);

$android->is(Family::Unix); // true
```

## Standards

`$os->standards` is a `list<StandardInterface>`. The only predefined standard
is `Standard::Posix`:

```php
use Boson\Component\OsInfo\Standard;

if ($os->isSupports(Standard::Posix)) {
    // POSIX API is available
}
```

`Standard` has the same `from()`, `tryFrom()` and `cases()` as `Family`, and a
custom one is created with `new Standard('name', $parent)`.

## Override detection (tests, CI)

The detected values can be replaced with the environment variables
`BOSON_OS_FAMILY`, `BOSON_OS_NAME`, `BOSON_OS_VERSION`, `BOSON_OS_CODENAME`,
`BOSON_OS_EDITION` and `BOSON_OS_STANDARDS` (a list separated by `:` or `;`):

```bash
BOSON_OS_FAMILY=Linux BOSON_OS_NAME="Custom OS" BOSON_OS_VERSION=1.0 php app.php
```

## Gotchas

- Do not branch on `\PHP_OS_FAMILY` or `\PHP_OS` next to this package: use
  `Family::createFromGlobals()->is(...)`, which understands the hierarchy and
  honours the overrides.
- `$family === Family::Unix` is `false` on Linux and macOS. "Unix-like" is
  `$family->is(Family::Unix)`.
- `Family::Linux` and the other constants are `FamilyInterface` objects, not
  instances of `Family` and not enum cases. Type-hint `FamilyInterface`,
  never `Family`, and do not use `instanceof Family` or `->value`. The same
  applies to `Standard` and `StandardInterface`.
- `is()` compares by identity, so `new Family('Linux')` is not
  `Family::Linux`. Use the constants or `Family::from()` for predefined names.
  `equals()` compares the exact `name` of two objects.
- A `match ($family) { Family::Linux => ... }` misses descendants and custom
  families. Add a `default` arm or use `is()`.
- An OS family that is not predefined is not an error: the family is a custom
  root one for which every `is(Family::X)` is `false`, so always keep a
  fallback branch.
- `BOSON_OS_FAMILY` and `BOSON_OS_STANDARDS` accept predefined names only,
  unknown values are ignored.
- `codename` and `edition` are frequently `null`. Never concatenate or parse
  them unchecked.
- The format of `version` differs between systems. Do not assume semver.
- Both `createFromGlobals()` methods cache the result for the lifetime of the
  process. The overrides are read from `$_SERVER`, so they must be real
  environment variables of the process: a `putenv()` call has no effect.
