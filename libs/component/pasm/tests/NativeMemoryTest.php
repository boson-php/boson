<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests;

use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Driver\Memory\UnixMemory;
use Boson\Component\Pasm\Driver\Memory\WindowsMemory;
use Boson\Component\Pasm\Exception\InternalErrorException;
use FFI\CData;
use FFI\ParserException;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * Checks each operation of the executable memory of the current operating
 * system separately, without executing any code, so a failure points to
 * the failed operation and the tests run on any CPU architecture.
 */
#[Test]
final class NativeMemoryTest
{
    private const int PAGE = 4096;

    private ExecutableMemoryInterface $memory;

    #[BeforeTest]
    public function createMemory(): void
    {
        $this->memory = match (\PHP_OS_FAMILY) {
            'Windows' => new WindowsMemory(),
            'Linux' => UnixMemory::createForLinux(),
            'Darwin' => UnixMemory::createForMacOS(),
            'BSD' => UnixMemory::createForBSD(),
            default => throw new SkipTest(\sprintf('No memory for the "%s" OS', \PHP_OS_FAMILY)),
        };
    }

    public function testMemoryIsAllocated(): void
    {
        $memory = $this->memory->allocate(self::PAGE);

        Assert::false(\FFI::isNull($memory));

        $this->memory->release($memory, self::PAGE);
    }

    public function testAllocatedMemoryIsWritable(): void
    {
        $memory = $this->memory->allocate(self::PAGE);

        \FFI::memcpy($memory, 'boson', 5);

        Assert::same(\FFI::string($memory, 5), 'boson');

        $this->memory->release($memory, self::PAGE);
    }

    public function testMemoryIsProtected(): void
    {
        $memory = $this->memory->allocate(self::PAGE);

        $this->memory->protect($memory, self::PAGE);

        // The protected memory stays readable
        Assert::same(\FFI::string($memory, 1), "\x00");

        $this->memory->release($memory, self::PAGE);
    }

    public function testMultiPageMemoryIsProtected(): void
    {
        $memory = $this->memory->allocate(self::PAGE * 3 + 1);

        $this->memory->protect($memory, self::PAGE * 3 + 1);
        $this->memory->release($memory, self::PAGE * 3 + 1);

        Assert::true(true);
    }

    public function testMemoryIsCastToFunctionPointer(): void
    {
        $memory = $this->memory->allocate(self::PAGE);

        $function = $this->memory->cast('int32_t(*)(int32_t)', $memory);

        Assert::instanceOf($function, CData::class);
        Assert::false(\FFI::isNull($function));

        $this->memory->release($memory, self::PAGE);
    }

    public function testInvalidSignatureIsRejected(): void
    {
        $memory = $this->memory->allocate(self::PAGE);

        try {
            $this->memory->cast('not a type', $memory);

            Assert::fail('Invalid signature is accepted');
        } catch (ParserException $e) {
            Assert::string($e->getMessage())->contains('not');
        } finally {
            $this->memory->release($memory, self::PAGE);
        }
    }

    /**
     * Exceeds the address space, so the allocation fails
     * (`MAP_FAILED` of the `mmap`, `NULL` of the `VirtualAlloc`).
     */
    public function testHugeAllocationIsRejected(): never
    {
        Expect::exception(InternalErrorException::class)
            ->withMessageContaining('could not allocate');

        $this->memory->allocate(1 << 62);
    }

    public function testEmptyAllocationIsRejected(): never
    {
        Expect::exception(InternalErrorException::class);

        $this->memory->allocate(0);
    }
}
