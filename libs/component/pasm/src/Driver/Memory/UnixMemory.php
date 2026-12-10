<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Driver\Memory;

use Boson\Component\Pasm\Driver\Nix\Libc;
use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;

/**
 * Executable memory of the Unix-like systems based on the {@see Libc::mmap()}.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Pasm
 */
final readonly class UnixMemory implements ExecutableMemoryInterface
{
    /**
     * Memory protection flag: readable.
     */
    private const int PROT_READ = 0x01;

    /**
     * Memory protection flag: writable.
     */
    private const int PROT_WRITE = 0x02;

    /**
     * Memory protection flag: executable.
     */
    private const int PROT_EXEC = 0x04;

    /**
     * The {@see Libc::mmap()} flag: private mapping.
     */
    private const int MAP_PRIVATE = 0x02;

    /**
     * The {@see Libc::mmap()} failure return value.
     */
    private const int MAP_FAILED = -0x01;

    /**
     * The `MAP_ANONYMOUS` flag of the Linux.
     *
     * @link https://man7.org/linux/man-pages/man2/mmap.2.html
     */
    private const int LINUX_MAP_ANONYMOUS = 0x20;

    /**
     * The `MAP_ANON` flag of the MacOS and the BSD family (FreeBSD,
     * OpenBSD, NetBSD, DragonFly).
     *
     * @link https://man.freebsd.org/cgi/man.cgi?query=mmap&sektion=2
     * @link https://github.com/nneonneo/osx-10.9-opensource/blob/master/xnu-2422.1.72/bsd/sys/mman.h#L150
     */
    private const int BSD_MAP_ANONYMOUS = 0x1000;

    private Libc $libc;

    /**
     * @param int<-2147483648, 2147483647> $flags The {@see Libc::mmap()}
     *        flags of the private anonymous mapping, the value of the
     *        anonymous mapping flag differs between the systems
     */
    private function __construct(
        private int $flags,
    ) {
        // The libc is loaded on the first use only
        $this->libc = new \ReflectionClass(Libc::class)
            ->newLazyProxy(static fn(): Libc => new Libc());
    }

    public static function createForLinux(): self
    {
        return new self(self::MAP_PRIVATE | self::LINUX_MAP_ANONYMOUS);
    }

    public static function createForMacOS(): self
    {
        return new self(self::MAP_PRIVATE | self::BSD_MAP_ANONYMOUS);
    }

    public static function createForBSD(): self
    {
        return new self(self::MAP_PRIVATE | self::BSD_MAP_ANONYMOUS);
    }

    public function allocate(int $length): CData
    {
        $memory = $this->libc->mmap(
            addr: null,
            length: $length,
            prot: self::PROT_READ | self::PROT_WRITE,
            flags: $this->flags,
            fd: -1,
            offset: 0,
        );

        /**
         * On error, the value `MAP_FAILED` (that is, `(void *) -1`) is
         * returned, and `errno` is set to indicate the error.
         *
         * @link https://man7.org/linux/man-pages/man2/mmap.2.html
         */
        if ($memory !== null
            && !\FFI::isNull($memory)
            && $this->libc->cast('intptr_t', $memory)->cdata !== self::MAP_FAILED) {
            return $memory;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(
            message: \sprintf('mmap failed (could not allocate %d bytes)', $length),
        );
    }

    public function protect(CData $memory, int $length): void
    {
        /**
         * On error, the {@see Libc::mprotect()} system calls return `-1`,
         * and `errno` is set to indicate the error.
         *
         * @link https://man7.org/linux/man-pages/man2/mprotect.2.html
         */
        if ($this->libc->mprotect($memory, $length, self::PROT_READ | self::PROT_EXEC) === 0) {
            return;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(
            message: 'mprotect failed (could not make memory executable)',
        );
    }

    public function release(CData $memory, int $length): void
    {
        /**
         * Upon successful completion, {@see Libc::munmap()} shall return `0`;
         * otherwise, it shall return `-1` and set errno to indicate the error.
         *
         * @link https://man7.org/linux/man-pages/man3/munmap.3p.html
         */
        if ($this->libc->munmap($memory, $length) === 0) {
            return;
        }

        throw InternalErrorException::becauseInternalErrorOccurs(
            message: 'munmap failed (could not release memory)',
        );
    }

    public function cast(string $signature, CData $memory): CData
    {
        return $this->libc->cast($signature, $memory);
    }
}
