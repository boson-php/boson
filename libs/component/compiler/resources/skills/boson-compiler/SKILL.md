---
name: boson-compiler
description: Explains how to build a Boson application into a phar archive and standalone executables for Windows, Linux and macOS with the boson-php/compiler package. Use when the task mentions the vendor/bin/boson CLI, its init, pack or compile commands, the boson.json configuration file (target, entrypoint, build, mount, extensions, ini, sfx), or packaging, distributing and shipping a Boson desktop application as a binary.
---

# boson-compiler

`boson-php/compiler` is the `vendor/bin/boson` command line tool. It packs the
application sources into a phar archive and glues the archive onto a prebuilt PHP
runtime for each target platform. It is configured by a `boson.json` file.

## Install

```bash
composer require boson-php/compiler
```

Requires PHP `^8.4`. The first build needs network access: the `humbug/box` phar and
the PHP runtimes (SFX files) are downloaded from GitHub and kept in `<output>/.temp`.

## Commands

```bash
vendor/bin/boson init              # create boson.json from the template
vendor/bin/boson pack              # build the phar archive only
vendor/bin/boson compile           # pack, then build every target
vendor/bin/boson compile --no-pack # build targets from the already packed phar
```

Options of all three commands:

- `--config`, `-c`: path to the configuration file, `boson.json` by default.
- `--app`: application name, overrides `name`.
- `--entry`: entrypoint file, overrides `entrypoint`.
- `--box-version`: version of `humbug/box`, overrides `box-version`.

Add `-v`, `-vv` or `-vvv` for more detailed build output.

`init` asks for confirmation before overwriting an existing `boson.json`.

## Configuration

A minimal `boson.json`:

```json
{
    "name": "app",
    "entrypoint": "index.php",
    "target": [
        { "type": "windows", "arch": "amd64" },
        { "type": "linux", "arch": "arm64" },
        { "type": "phar" }
    ],
    "build": {
        "finder": [
            { "directory": "src", "name": "*.php" },
            { "directory": "vendor", "name": "*.php", "not-name": ["*Test.php"] }
        ]
    }
}
```

Top-level keys (only `target` is required, unknown keys are rejected):

- `name`: application name, `app` by default. It names the phar and the executables.
- `entrypoint`: PHP file that starts the application, `index.php` by default. It is
  always added to the archive.
- `target`: list of compilation targets, see below.
- `root`: application root directory, the directory of the config file by default.
- `output`: build directory, `build` inside the current working directory by default.
- `build`: what goes into the archive. `files` and `directories` are lists of paths
  relative to the root. `finder` is a list of rules with a required `directory` and
  optional `not-directory`, `name`, `not-name`, each a string or a list of strings.
- `mount`: files and directories that are NOT packed. They are copied next to each
  built target and are available to the application under the same relative path.
- `extensions`: PHP extensions the application needs.
- `ini`: `php.ini` values (string, number or boolean) for the built executables.
- `box-version`: `humbug/box` version in the `x.y.z` form.

## Targets

Each `target` entry has a `type` and an optional `output` (directory name inside the
build directory):

- `windows`, `linux`, `macos`: a standalone executable. Extra keys: `arch` (`amd64` by
  default, or `arm64`), `ini` (values added to the common `ini` for this target) and
  `sfx` (path to a custom PHP runtime file).
- `phar`: the phar archive together with the native libraries, without a PHP runtime.
- A class name implementing `Boson\Component\Compiler\Target\TargetFactoryInterface`
  for a custom target.

The result is placed in `<output>/<type>/<arch>`, for example `build/windows/amd64`
with `app.exe`, or in `<output>/phar`. Ship the whole directory: the native library and
the mounted files next to the executable are required at runtime.

## Gotchas

- `ffi.enable=1` is always added to the `ini` of a built executable, do not repeat it.
- The prebuilt runtimes exist in two editions, selected automatically by `extensions`:
  a minimal one (ctype, ffi, filter, iconv, opcache, phar, shmop, sockets, zlib) and a
  standard one that adds curl, dom, libxml, mbstring, openssl, pdo, pdo_sqlite, sodium,
  sqlite3 and xml. Any other extension fails the build with instructions to build a
  custom runtime and to pass it in the `sfx` key of the target.
- Windows targets support `amd64` only.
- The `arm64` architecture produces a directory named `aarch64`, for example
  `build/linux/aarch64`.
- The default `output` and a relative `output` from `boson.json` are both resolved
  against the current working directory, not against `root`. Run the CLI from the
  project root.
- A missing configuration file is not an error: defaults are used and, since there are
  no targets, `compile` only packs.
- An invalid `boson.json` (bad JSON or a schema violation) stops the command with an
  error message.
- The directory of a target is deleted and created again on every `compile`. Do not
  keep your own files there.
- Generated build files live in `<output>/.temp` and are refreshed only when
  `boson.json` is newer than them. After changing `--app` or `--entry` on the command
  line, delete `.temp/box.json` and `.temp/entrypoint.php`.
- The `--temp` option is accepted but has no effect.
- The output directory receives its own `.gitignore` that ignores everything in it.
