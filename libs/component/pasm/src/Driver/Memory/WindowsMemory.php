<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Memory;

use Boson\Component\Pasm\Driver\Win32\Kernel32;
use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;

/**
 * Executable memory of the Windows based on the {@see Kernel32::VirtualAlloc()}.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
final readonly class WindowsMemory implements ExecutableMemoryInterface
{
    /**
     * Enables read-only or read/write access to the committed region
     * of pages. If Data Execution Prevention is enabled, attempting
     * to execute code in the committed region results in an access
     * violation.
     */
    private const int PAGE_READWRITE = 0x0000_0004;

    /**
     * Enables execute or read-only access to the committed region
     * of pages. An attempt to write to the committed region results
     * in an access violation.
     */
    private const int PAGE_EXECUTE_READ = 0x0000_0020;

    /**
     * Allocates memory charges (from the overall size of memory and the
     * paging files on disk) for the specified reserved memory pages.
     */
    private const int MEM_COMMIT = 0x0000_1000;

    /**
     * Reserves a range of the process's virtual address space without
     * allocating any actual physical storage in memory or in the
     * paging file on disk.
     */
    private const int MEM_RESERVE = 0x0000_2000;

    /**
     * Releases the specified region of pages. After this operation,
     * the pages are in the free state.
     */
    private const int MEM_RELEASE = 0x0000_8000;

    private Kernel32 $kernel32;

    public function __construct()
    {
        // The kernel32 is loaded on the first use only
        $this->kernel32 = new \ReflectionClass(Kernel32::class)
            ->newLazyProxy(static fn(): Kernel32 => new Kernel32());
    }

    public function allocate(int $length): CData
    {
        $memory = $this->kernel32->VirtualAlloc(
            lpAddress: null,
            dwSize: $length,
            flAllocationType: self::MEM_COMMIT | self::MEM_RESERVE,
            flProtect: self::PAGE_READWRITE,
        );

        if ($memory !== null && !\FFI::isNull($memory)) {
            return $memory;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(\sprintf(
            'VirtualAlloc failed (could not allocate %d bytes, error 0x%x)',
            $length,
            $this->kernel32->GetLastError(),
        ));
    }

    public function protect(CData $memory, int $length): void
    {
        $previous = $this->kernel32->new('DWORD');

        $isProtected = $this->kernel32->VirtualProtect(
            lpAddress: $memory,
            dwSize: $length,
            flNewProtect: self::PAGE_EXECUTE_READ,
            lpflOldProtect: \FFI::addr($previous),
        );

        if ($isProtected) {
            return;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(\sprintf(
            'VirtualProtect failed (could not make memory executable, error 0x%x)',
            $this->kernel32->GetLastError(),
        ));
    }

    public function release(CData $memory, int $length): void
    {
        // The whole region is released, so the size must be zero
        if ($this->kernel32->VirtualFree($memory, 0, self::MEM_RELEASE)) {
            return;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(\sprintf(
            'VirtualFree failed (could not release memory, error 0x%x)',
            $this->kernel32->GetLastError(),
        ));
    }

    public function cast(string $signature, CData $memory): CData
    {
        return $this->kernel32->cast($signature, $memory);
    }
}
