---
name: boson-pasm
description: Runs raw machine code from PHP through FFI with boson-php/pasm. Use when executing assembly or opcodes from PHP, calling CPU instructions such as cpuid or rdtsc, turning a byte string into a callable function, or when Boson\Component\Pasm\Executor and its compile() method appear.
---

# boson-pasm

`boson-php/pasm` places a string of machine code into executable memory and returns it
as a PHP callable. It is not an assembler: the code is passed as ready bytes.

## Install

```bash
composer require boson-php/pasm
```

Requires PHP 8.5 and `ext-ffi` (enabled: `ffi.enable=1`, or `preload` with preloading).
Works on Windows, Linux, macOS and BSD.

## Compile and call

`compile()` takes a C function pointer type and the bytes of the function body:

```php
use Boson\Component\Pasm\Executor;

$executor = new Executor();

// x86-64 only
$cpuid = $executor->compile('int32_t(*)()',
    code: "\x53"                 // push rbx (callee-saved, cpuid overwrites it)
        . "\xB8\x01\x00\x00\x00" // mov eax, 0x1
        . "\x0F\xA2"             // cpuid
        . "\x5B"                 // pop rbx
        . "\xC3"                 // ret
);

$eax = $cpuid();

echo 'stepping: ' . ($eax & 0x0F);
```

Arguments and the result follow the signature:

```php
$sum = $executor->compile('int32_t(*)(int32_t, int32_t)', $code);

$sum(40, 2); // 42
```

The signature is any function pointer type FFI can parse: `void(*)()`,
`int64_t(*)(int64_t)`, `double(*)(double)`.

## Lifetime

The memory of the code lives as long as the returned callable and is freed when the
callable is destroyed. The callable does not depend on the `Executor`, which may be
dropped right after `compile()`.

## Gotchas

- The code is executed as is, without any check. A wrong byte, a wrong calling
  convention or a clobbered callee-saved register crashes the whole PHP process with no
  exception to catch.
- Machine code is specific to the CPU architecture and, for arguments, to the calling
  convention of the OS (the first integer argument is in `rcx` on Windows x86-64 and in
  `rdi` on Linux and macOS). Select the bytes by architecture and OS before compiling,
  `boson-php/cpu-info` and `boson-php/os-info` detect both.
- The code must end with a return instruction (`"\xC3"` on x86-64), otherwise the CPU
  runs past the end of the buffer.
- Use double-quoted strings for the bytes: `'\xC3'` in single quotes is four characters,
  not one byte.
- Both arguments must be non-empty strings.
- `compile()` throws `PasmException` subclasses when no driver supports the OS or the
  memory cannot be allocated, an `FFI\ParserException` for an invalid signature, and an
  `FFI\Env\Exception\EnvironmentException` when FFI is not available.
- Do not use it where an FFI binding to an existing C function does the job. This
  package is for instructions that have no C API.
