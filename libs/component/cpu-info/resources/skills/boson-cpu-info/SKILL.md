---
name: boson-cpu-info
description: Explains how to detect the CPU of the current machine in PHP with the boson-php/cpu-info package - architecture, vendor, model name, physical cores, logical threads and supported instruction sets (SSE, AVX2 and so on). Use when code mentions Boson\Component\CpuInfo, CentralProcessor, Architecture, InstructionSet or the BOSON_CPU_* environment variables, or when the task is to get the CPU core count, check x86_64 versus arm64, or branch on SIMD support.
---

# boson-cpu-info

`boson-php/cpu-info` describes the CPU of the machine the PHP process runs on:
architecture, vendor, name, number of cores and threads, supported instruction
sets. Namespace: `Boson\Component\CpuInfo`.

## Install

```bash
composer require boson-php/cpu-info
```

Requires PHP `^8.4`. It depends on `boson-php/pasm`, which requires `ext-ffi`.

## Detect the current CPU

```php
use Boson\Component\CpuInfo\CentralProcessor;

$cpu = CentralProcessor::createFromGlobals();

echo $cpu->arch;      // "amd64" (ArchitectureInterface, stringable)
echo $cpu->vendor;    // "AuthenticAMD"
echo $cpu->name;      // "AMD Ryzen 9 5900X 12-Core Processor", or null
echo $cpu->cores;     // 12, physical cores
echo $cpu->threads;   // 24, logical cores, never less than $cpu->cores

echo \implode(', ', $cpu->instructionSets); // "mmx, sse, sse2, ..."
```

Everything is a readonly property, there are no getters. `$cpu->name` is
`?string`, `$cpu->instructionSets` is a `list<InstructionSetInterface>`.

Use `$cpu->threads` to size a worker pool, `$cpu->cores` only when physical
cores matter.

## Architecture only

When the rest of the CPU information is not needed:

```php
use Boson\Component\CpuInfo\Architecture;

$arch = Architecture::createFromGlobals(); // ArchitectureInterface

echo $arch->name; // "aarch64"
```

### Compare architectures

```php
// This architecture or its descendant
if ($arch->is(Architecture::x86)) { /* x86 and amd64 */ }

// Exactly this architecture
if ($arch === Architecture::Amd64) { /* 64-bit x86 only */ }

Architecture::Amd64->is(Architecture::x86); // true
Architecture::x86->is(Architecture::Amd64); // false
Architecture::Arm64->parent;                // Architecture::Arm
```

Predefined constants: `x86`, `Amd64` (child of `x86`), `Arm`, `Arm64` (child of
`Arm`), `Itanium`, `RiscV32`, `RiscV64` (child of `RiscV32`), `Mips`, `Mips64`
(child of `Mips`), `PowerPc`, `PowerPc64` (child of `PowerPc`), `Sparc`,
`Sparc64` (child of `Sparc`).

### Resolve an architecture by name

Names are case-insensitive and common aliases are accepted.

```php
Architecture::from('x86_64');      // Architecture::Amd64
Architecture::tryFrom('aarch64');  // Architecture::Arm64
Architecture::tryFrom('s390x');    // null
Architecture::from('s390x');       // throws \ValueError
Architecture::cases();             // the architectures resolvable by name

new Architecture('s390x');         // custom architecture, optional parent as 2nd argument
```

## Instruction sets

```php
use Boson\Component\CpuInfo\InstructionSet;

if ($cpu->isSupports(InstructionSet::AVX2)) {
    // AVX2 code path
}
```

Predefined constants: `MMX`, `SSE`, `SSE2`, `SSE3`, `SSSE3`, `SSE4_1`,
`SSE4_2`, `FMA3`, `AVX`, `AVX2`, `AVX512F`, `AES`, `EM64T`, `POPCNT`, `F16C`.

`InstructionSet` has the same `from()`, `tryFrom()` and `cases()` as
`Architecture`:

```php
InstructionSet::from('sse4.1');     // InstructionSet::SSE4_1
InstructionSet::from('SSE4_1');     // InstructionSet::SSE4_1
InstructionSet::tryFrom('altivec'); // null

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
  `Architecture::PowerPc->name` is `"ppc"`. Compare objects, not hand-written
  strings.
- `$a->is($b)` is directional and compares by identity: a 64-bit architecture
  "is" its 32-bit parent, not the other way round, and a custom
  `new Architecture('amd64')` is not `Architecture::Amd64`.
- `equals()` compares the exact `name` of two objects and accepts only objects:
  `$arch->equals('amd64')` is always `false`.
- `isSupports()` compares by identity too, pass the `InstructionSet::*`
  constants or the result of `from()`.
- `Architecture::RiscV32` has no name mapping: `from('riscv32')` throws and
  `cases()` does not list it.
- An architecture name outside the predefined list and its aliases (in
  `BOSON_CPU_ARCH` or reported by the machine, like `"armv7l"`) makes
  `createFromGlobals()` throw `\ValueError`.
- `createFromGlobals()` caches its result for the lifetime of the process.
  The overrides are read from `$_SERVER`, so they must be real environment
  variables of the process: a `putenv()` call has no effect.
- `BOSON_CPU_CORES` and `BOSON_CPU_THREADS` are cast to integers with a minimum
  of `1`. `threads` is never less than `cores`.
- Undetected values fall back: `name` is `null`, `cores` and `threads` default
  to `1`, `instructionSets` may be empty. `isSupports()` returning `false`
  means "not reported", keep a portable fallback path.
