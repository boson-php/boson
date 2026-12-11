<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo;

use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

/**
 * Bindings of the kernel32 system information functions.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class Kernel32
{
    private \FFI $ffi;

    /**
     * @throws EnvironmentException in case of the FFI extension
     *         is not available
     * @throws FFIException in case of the library cannot be loaded
     */
    public function __construct()
    {
        Runtime::assertAvailable();

        $this->ffi = \FFI::cdef(
            code: (string) \file_get_contents(__FILE__, offset: __COMPILER_HALT_OFFSET__),
            lib: 'kernel32.dll',
        );
    }

    /**
     * @param CType|non-empty-string $type
     *
     * @throws ParserException in case of the type declaration is invalid
     */
    public function new(CType|string $type): CData
    {
        return $this->ffi->new($type);
    }

    /**
     * @param CType|non-empty-string $type
     *
     * @throws ParserException in case of the type declaration is invalid
     */
    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        return $this->ffi->cast($type, $ptr);
    }

    /**
     * Retrieves information about the current system, the number of
     * processors is limited by the processor group of the calling thread.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/sysinfoapi/nf-sysinfoapi-getnativesysteminfo
     *
     * @param CData $lpSystemInfo Pointer to the `SYSTEM_INFO`
     */
    public function GetNativeSystemInfo(CData $lpSystemInfo): void
    {
        $this->ffi->GetNativeSystemInfo($lpSystemInfo);
    }

    /**
     * Retrieves information about logical processors of the processor
     * group of the calling thread.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/sysinfoapi/nf-sysinfoapi-getlogicalprocessorinformation
     *
     * @param CData $ReturnedLength Pointer to the `DWORD` with the size of
     *        the buffer, which receives the size of the data
     */
    public function GetLogicalProcessorInformation(?CData $Buffer, CData $ReturnedLength): bool
    {
        return $this->ffi->GetLogicalProcessorInformation($Buffer, $ReturnedLength) !== 0;
    }

    /**
     * Retrieves information about the relationships of logical
     * processors of all processor groups.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/sysinfoapi/nf-sysinfoapi-getlogicalprocessorinformationex
     *
     * @param int<0, 65535> $RelationshipType
     * @param CData|null $Buffer Buffer of the variable-sized records,
     *        each starts with the `RECORD_HEADER`
     * @param CData $ReturnedLength Pointer to the `DWORD` with the size of
     *        the buffer, which receives the size of the data
     */
    public function GetLogicalProcessorInformationEx(int $RelationshipType, ?CData $Buffer, CData $ReturnedLength): bool
    {
        return $this->ffi->GetLogicalProcessorInformationEx($RelationshipType, $Buffer, $ReturnedLength) !== 0;
    }

    /**
     * Returns the number of active processors in a processor group
     * or in the system.
     *
     * @link https://learn.microsoft.com/en-us/windows/win32/api/winbase/nf-winbase-getactiveprocessorcount
     *
     * @param int<0, 65535> $GroupNumber The group number or `ALL_PROCESSOR_GROUPS`
     *
     * @return int<0, 4294967295> The number of processors or zero on error
     */
    public function GetActiveProcessorCount(int $GroupNumber): int
    {
        return $this->ffi->GetActiveProcessorCount($GroupNumber);
    }
}

__halt_compiler();

typedef unsigned long DWORD;
typedef DWORD *PDWORD;
typedef unsigned short WORD;
typedef uintptr_t ULONG_PTR;
typedef ULONG_PTR DWORD_PTR;
typedef void *LPVOID;
typedef unsigned char BYTE;
typedef uint64_t ULONGLONG;
typedef int BOOL;

typedef struct _SYSTEM_INFO {
    WORD wProcessorArchitecture;
    WORD wReserved;
    DWORD     dwPageSize;
    LPVOID    lpMinimumApplicationAddress;
    LPVOID    lpMaximumApplicationAddress;
    DWORD_PTR dwActiveProcessorMask;
    DWORD     dwNumberOfProcessors;
    DWORD     dwProcessorType;
    DWORD     dwAllocationGranularity;
    WORD      wProcessorLevel;
    WORD      wProcessorRevision;
} SYSTEM_INFO,
  *LPSYSTEM_INFO;

typedef enum _LOGICAL_PROCESSOR_RELATIONSHIP {
    RelationProcessorCore,
    RelationNumaNode,
    RelationCache,
    RelationProcessorPackage,
    RelationGroup,
    RelationProcessorDie,
    RelationNumaNodeEx,
    RelationProcessorModule,
    RelationAll = 0xffff
} LOGICAL_PROCESSOR_RELATIONSHIP;

typedef enum _PROCESSOR_CACHE_TYPE {
    CacheUnified,
    CacheInstruction,
    CacheData,
    CacheTrace,
    CacheUnknown
} PROCESSOR_CACHE_TYPE,
  *PPROCESSOR_CACHE_TYPE;

typedef struct _CACHE_DESCRIPTOR {
    BYTE                 Level;
    BYTE                 Associativity;
    WORD                 LineSize;
    DWORD                Size;
    PROCESSOR_CACHE_TYPE Type;
} CACHE_DESCRIPTOR,
  *PCACHE_DESCRIPTOR;

typedef struct _SYSTEM_LOGICAL_PROCESSOR_INFORMATION {
    ULONG_PTR                      ProcessorMask;
    LOGICAL_PROCESSOR_RELATIONSHIP Relationship;
    union {
        struct {
            BYTE Flags;
        } ProcessorCore;
        struct {
            DWORD NodeNumber;
        } NumaNode;
        CACHE_DESCRIPTOR Cache;
        ULONGLONG        Reserved[2];
    } DUMMYUNIONNAME;
} SYSTEM_LOGICAL_PROCESSOR_INFORMATION,
  *PSYSTEM_LOGICAL_PROCESSOR_INFORMATION;

/**
 * The common header of the SYSTEM_LOGICAL_PROCESSOR_INFORMATION_EX
 * records, the Size is the size of the whole record.
 */
typedef struct _RECORD_HEADER {
    LOGICAL_PROCESSOR_RELATIONSHIP Relationship;
    DWORD                          Size;
} RECORD_HEADER;

void GetNativeSystemInfo(
    LPSYSTEM_INFO lpSystemInfo
);

BOOL GetLogicalProcessorInformation(
    PSYSTEM_LOGICAL_PROCESSOR_INFORMATION Buffer,
    PDWORD                                ReturnedLength
);

BOOL GetLogicalProcessorInformationEx(
    LOGICAL_PROCESSOR_RELATIONSHIP RelationshipType,
    void                           *Buffer,
    PDWORD                         ReturnedLength
);

DWORD GetActiveProcessorCount(
    WORD GroupNumber
);
