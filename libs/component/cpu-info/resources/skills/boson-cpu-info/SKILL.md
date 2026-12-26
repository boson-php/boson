---
name: boson-cpu-info
description: Explains how to detect the CPU of the current machine in PHP with the boson-php/cpu-info package - architecture, vendor, model name, physical cores, logical threads and supported instruction sets (SSE, AVX2, NEON and so on). Use when code mentions CentralProcessor, Architecture, InstructionSet or the BOSON_CPU_* environment variables, or when the task is to get the CPU core count, check x86_64 versus arm64, or branch on SIMD support.
---

# boson-cpu-info

`boson-php/cpu-info` describes the CPU of the machine the PHP process runs on:
architecture, vendor, name, number of cores and threads, supported instruction
sets. Namespace: `Boson\Component\CpuInfo`.

## Install

```bash
composer require boson-php/cpu-info
```

Requires PHP `^8.4` and `ext-ffi` (a hard requirement of the package, not a
suggestion).

## Detect the current CPU

```php
use Boson\Component\CpuInfo\CentralProcessor;

$cpu = CentralProcessor::createFromGlobals();

echo $cpu->arch;      // "amd64" (ArchitectureInterface, stringable)
echo $cpu->vendor;    // "AuthenticAMD"
echo $cpu->name;      // "AMD Ryzen 9 5900X 12-Core Processor"
echo $cpu->cores;     // 12, physical cores
echo $cpu->threads;   // 24, logical cores, never less than $cpu->cores

echo \implode(', ', $cpu->instructionSets); // "mmx, sse, sse2, ..."
```

Everything is a readonly property, there are no getters. `$cpu->instructionSets`
is a `list<InstructionSetInterface>`.

Use `$cpu->threads` to size a worker pool, `$cpu->cores` only when physical
cores matter.

## Architecture only

When the rest of the CPU information is not needed:

```php
use Boson\Component\CpuInfo\Architecture;

$arch = Architecture::createFromGlobals();

echo $arch->name; // "aarch64"
```

### Compare architectures

```php
// Exactly this architecture
if ($arch->equals(Architecture::Amd64)) { /* 64-bit x86 only */ }

// This architecture or its descendant
if ($arch->is(Architecture::x86)) { /* x86 and amd64 */ }

Architecture::Amd64->is(Architecture::x86); // true
Architecture::x86->is(Architecture::Amd64); // false
Architecture::Arm64->parent;                // Architecture::Arm
```

Predefined constants: `x86`, `Amd64` (child of `x86`), `Arm`, `Arm64` (child of
`Arm`), `Itanium`, `RiscV32`, `RiscV64` (child of `RiscV32`), `Mips`, `Mips64`
(child of `Mips`), `PowerPc`, `PowerPc64` (child of `PowerPc`), `Sparc`,
`Sparc64` (child of `Sparc`).

### Resolve an architecture by name

`from()` and `tryFrom()` accept only the exact canonical name (the `->name` of
the constants, always in lower case), like a native enum. `of()` and
`isBuiltin()` are case-insensitive and accept the aliases too.

```php
Architecture::from('amd64');       // Architecture::Amd64
Architecture::from('x86_64');      // throws \ValueError, this is an alias
Architecture::tryFrom('aarch64');  // Architecture::Arm64
Architecture::tryFrom('arm64');    // null, this is an alias

Architecture::of('x86_64');        // Architecture::Amd64
Architecture::of('s390x');         // custom architecture named "s390x"
Architecture::isBuiltin('x86_64'); // true
Architecture::isBuiltin('s390x');  // false
Architecture::cases();             // the 13 predefined architectures
```

`of()` never fails on an unknown name (only on an empty one), it returns a
custom architecture without a parent. Use it for names that come from outside.
The same name gives the same object while that object is in use.

The second argument defines a custom architecture. It is called only when the
name is neither predefined nor already created, and its result is returned by
the next `of()` calls with the same name, so keep the name of `$base`:

```php
$x32 = Architecture::of('x32', static fn(Architecture $base) => new Architecture(
    name: $base->name,
    parent: Architecture::Amd64,
));

$x32->is(Architecture::x86);     // true
Architecture::of('x32') === $x32; // true
```

## Instruction sets

```php
use Boson\Component\CpuInfo\InstructionSet;

if ($cpu->isSupports(InstructionSet::AVX2)) {
    // AVX2 code path
}
```

Predefined constants: `MMX`, `SSE`, `SSE2`, `SSE3`, `SSSE3`, `SSE4_1`,
`SSE4_2`, `FMA3`, `AVX`, `AVX2`, `AVX512F`, `AES`, `EM64T`, `POPCNT`, `F16C`
(x86), `NEON`, `SVE`, `SVE2`, `CRC32` (ARM). `AES` is shared by both families.

`InstructionSet` has the same `from()`, `tryFrom()`, `of()`, `isBuiltin()` and
`cases()` as `Architecture`:

```php
InstructionSet::from('sse4.1');     // InstructionSet::SSE4_1
InstructionSet::tryFrom('sse4_1');  // null, this is an alias
InstructionSet::of('sse4_1');       // InstructionSet::SSE4_1
InstructionSet::of('altivec');      // custom instruction set named "altivec"

echo InstructionSet::SSE4_1->name;  // "sse4.1"
```

## Override the detected values

For tests, containers and CI the detected values are replaced by environment
variables: `BOSON_CPU_ARCH`, `BOSON_CPU_NAME`, `BOSON_CPU_VENDOR`,
`BOSON_CPU_CORES`, `BOSON_CPU_THREADS`.

```bash
BOSON_CPU_ARCH=aarch64 BOSON_CPU_CORES=4 BOSON_CPU_THREADS=8 php app.php
```

There is no variable for the instruction sets.

## Gotchas

- `Architecture` and `InstructionSet` are NOT native enums. They are classes
  whose constants hold objects: no `->value`, no `match` exhaustiveness, type
  hints are `ArchitectureInterface` and `InstructionSetInterface`. The string
  form is `->name`, `(string) $x` or `->toString()`.
- Names differ from the constant names: `Architecture::Arm64->name` is
  `"aarch64"`, `Architecture::Amd64->name` is `"amd64"`,
  `Architecture::PowerPc->name` is `"ppc"`. Do not compare `->name` with a
  hand-written string, compare objects with `equals()` or `is()`.
- `equals()` accepts only objects: `$arch->equals('amd64')` is always `false`.
  Write `$arch->equals(Architecture::of('amd64'))`.
- `$a->is($b)` is directional: a 64-bit architecture "is" its 32-bit parent,
  not the other way round.
- `new` creates exactly what is given and does not look predefined values up:
  `new Architecture('amd64')` has no parent, so its `is(Architecture::x86)` is
  `false`, and `new Architecture('x86_64')` does not equal `Architecture::Amd64`.
  Prefer `of()`, which resolves predefined names and aliases.
- Never pass `php_uname('m')`, a kernel flag or user input to `from()` or
  `tryFrom()`: `"x86_64"`, `"arm64"`, `"armv7l"`, `"pni"` and `"asimd"` are
  aliases, which only `of()` and `isBuiltin()` accept, and `"AMD64"` of Windows
  is not the exact name `"amd64"`. The canonical name of
  `Architecture::Arm64` is `"aarch64"`, so even `from('arm64')` throws.
- `createFromGlobals()` caches its result for the lifetime of the process. Set
  the `BOSON_CPU_*` variables before the first call, a later `putenv()` has no
  effect. The two caches are separate: `CentralProcessor::createFromGlobals()`
  and `Architecture::createFromGlobals()` each read `BOSON_CPU_ARCH` on their
  own first call.
- An override that is not a positive integer (`BOSON_CPU_CORES=auto`, `0`) is
  silently ignored. `cores` is clamped to `threads`, so `BOSON_CPU_THREADS=2`
  on an 8-core machine gives 2 cores and 2 threads.
- Nothing is nullable, undetected values fall back instead: `vendor` becomes
  `"unknown"`, `name` becomes `"Generic <arch>"` (like `"Generic amd64"`),
  an unknown one of `cores` and `threads` equals the other one, both default
  to `1`. Do not treat these as real hardware facts.
- `instructionSets` may be empty or incomplete when the platform does not
  report them, so `isSupports()` returning `false` means "not reported", keep
  a portable fallback path.
- Detection reports predefined instruction sets only. For the detected CPU
  `$cpu->isSupports(InstructionSet::of('sha3'))` is always `false`.
- On a machine outside the predefined list the detected architecture is a
  custom one: `parent` is `null` and `is()` matches no predefined constant.
