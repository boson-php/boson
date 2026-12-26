<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Driver\Memory;

use Boson\Component\Pasm\Driver\Memory\ExecutableMemoryInterface;
use Boson\Component\Pasm\Driver\Memory\UnixMemory;
use Boson\Component\Pasm\Driver\Memory\WindowsMemory;
use Boson\Component\Pasm\Exception\InternalErrorException;
use Testo\Assert;
use Testo\Assert\ExpectNoAssertions;
use Testo\Core\Exception\SkipTest;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

/**
 * Checks the memory of the current operating system.
 */
#[Test]
final class ExecutableMemoryTest
{
    private const int PAGE = 4096;

    private ExecutableMemoryInterface $memory;

    #[BeforeTest]
    public function createMemory(): void
    {
        $this->memory = match (\PHP_OS_FAMILY) {
            'Windows' => new WindowsMemory(),
            'Linux' => UnixMemory::createForLinux(),
            'Darwin', 'BSD' => UnixMemory::createForBSD(),
            default => throw new SkipTest(\sprintf('No memory for the "%s" OS', \PHP_OS_FAMILY)),
        };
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

    #[ExpectNoAssertions]
    public function testMultiPageMemoryIsProtected(): void
    {
        $memory = $this->memory->allocate(self::PAGE * 3 + 1);

        $this->memory->protect($memory, self::PAGE * 3 + 1);
        $this->memory->release($memory, self::PAGE * 3 + 1);
    }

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
