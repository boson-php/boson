---
name: boson-pasm
description: Runs raw machine code from PHP through FFI with boson-php/pasm. Use when executing assembly or opcodes from PHP, calling CPU instructions such as cpuid, turning a byte string into a callable function, or when Boson\Component\Pasm\Executor, ExecutorInterface and the compile() method appear.
---

# boson-pasm

`boson-php/pasm` places a string of machine code into executable memory and returns it
as a PHP callable. It is not an assembler: the code is passed as ready bytes.
Namespace: `Boson\Component\Pasm`.

## Install

```bash
composer require boson-php/pasm
```

Requires PHP `^8.4` and `ext-ffi`, which must be enabled at runtime.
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

The signature is a function pointer type that FFI can parse, for example `void(*)()`,
`int64_t(*)(int64_t)` or `double(*)(double)`.

Type-hint `Boson\Component\Pasm\ExecutorInterface` in your own code, `Executor` is its
default implementation.

## Lifetime

The memory of the code lives as long as the returned callable and is released when the
callable is destroyed. The callable does not depend on the `Executor`, which may be
dropped right after `compile()`:

```php
$function = new Executor()->compile('int32_t(*)()', $code);

$function(); // still valid
```

Do not call it from a destructor that may run at the end of the process: PHP may have
released the memory already, then the call throws `FunctionReleasedException`.

## Gotchas

- The code is executed as is, without any check. A wrong byte, a wrong calling
  convention or a clobbered callee-saved register crashes the whole PHP process with no
  exception to catch.
- Machine code is specific to the CPU architecture and, for arguments, to the calling
  convention of the OS. On x86-64 the first integer argument is in `rcx` on Windows
  and in `rdi` on Linux and macOS. Select the bytes by architecture and OS before
  compiling, `boson-php/cpu-info` and `boson-php/os-info` detect both.
- The code must end with a return instruction (`"\xC3"` on x86-64).
- Use double-quoted strings for the bytes: `'\xC3'` in single quotes is four characters,
  not one byte.
- Both arguments must be non-empty strings.
- `compile()` throws a `Boson\Component\Pasm\Exception\PasmException` subclass when the
  OS is not supported or the memory cannot be allocated or made executable, an
  `FFI\ParserException` for an invalid signature, and an
  `FFI\Env\Exception\EnvironmentException` when FFI is not available.
- Do not use it where an FFI binding to an existing C function does the job. This
  package is for instructions that have no C API.
