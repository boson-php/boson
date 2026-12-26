<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Factory\Driver\Sysctl\LibcSysctl;
use Boson\Component\CpuInfo\Factory\Driver\Sysctl\SysctlInterface;
use Boson\Component\CpuInfo\InstructionSet;

final readonly class SysctlDriver implements
    NameDriverInterface,
    VendorDriverInterface,
    CoresDriverInterface,
    ThreadsDriverInterface,
    InstructionSetsDriverInterface
{
    /**
     * Note: The "hw.model" of macOS is the model of the Mac (like
     *       "MacBookPro18,3"), so it is the last one.
     *
     * @var list<non-empty-string>
     */
    private const array NAME_KEYS = ['machdep.cpu.brand_string', 'hw.model'];

    /**
     * The keys exist on the Intel Macs only.
     *
     * @var list<non-empty-string>
     */
    private const array VENDOR_KEYS = ['machdep.cpu.vendor'];

    /**
     * The key of the flag of the Apple Silicon, which has no vendor key.
     *
     * @var non-empty-string
     */
    private const string APPLE_SILICON_KEY = 'hw.optional.arm64';

    /**
     * @var non-empty-string
     */
    private const string APPLE_SILICON_VENDOR = 'Apple';

    /**
     * The keys of the ARM features of macOS by the name of the instruction
     * set (the "FEAT_*" keys exist since macOS 12).
     *
     * @var array<non-empty-string, list<non-empty-string>>
     */
    private const array ARM_FEATURE_KEYS = [
        'neon' => ['hw.optional.AdvSIMD', 'hw.optional.neon'],
        'aes' => ['hw.optional.arm.FEAT_AES'],
        'crc32' => ['hw.optional.armv8_crc32', 'hw.optional.arm.FEAT_CRC32'],
    ];

    /**
     * @var list<non-empty-string>
     */
    private const array CORES_KEYS = ['hw.physicalcpu', 'kern.smp.cores'];

    /**
     * @var list<non-empty-string>
     */
    private const array THREADS_KEYS = ['hw.logicalcpu', 'hw.ncpu'];

    public function __construct(
        /**
         * @internal the source of the values is replaceable for the testing purposes only
         */
        private SysctlInterface $sysctl = new LibcSysctl(),
    ) {}

    public function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString(self::NAME_KEYS);
    }

    public function tryGetVendor(ArchitectureInterface $arch): ?string
    {
        $vendor = $this->tryGetString(self::VENDOR_KEYS);

        if ($vendor === null && $this->tryGetFlag(self::APPLE_SILICON_KEY) === true) {
            return self::APPLE_SILICON_VENDOR;
        }

        return $vendor;
    }

    public function tryGetInstructionSets(ArchitectureInterface $arch): ?iterable
    {
        // The x86 process of the Rosetta 2 supports the x86
        // instruction sets, which are detected by the CPUID
        if (!$arch->is(Architecture::Arm)) {
            return null;
        }

        $result = [];
        $known = false;

        foreach (self::ARM_FEATURE_KEYS as $name => $keys) {
            foreach ($keys as $key) {
                $flag = $this->tryGetFlag($key);

                if ($flag === null) {
                    continue;
                }

                $known = true;

                if ($flag) {
                    $result[] = InstructionSet::from($name);
                }

                break;
            }
        }

        // The system without the keys (like FreeBSD)
        if (!$known) {
            return null;
        }

        return $result;
    }

    public function tryGetCores(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetCount(self::CORES_KEYS);
    }

    public function tryGetThreads(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetCount(self::THREADS_KEYS);
    }

    /**
     * @param list<non-empty-string> $keys
     *
     * @return non-empty-string|null
     */
    private function tryGetString(array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = \trim($this->sysctl->read($key) ?? '', "\0 ");

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param list<non-empty-string> $keys
     *
     * @return int<1, max>|null
     */
    private function tryGetCount(array $keys): ?int
    {
        foreach ($keys as $key) {
            $count = $this->tryGetInt($key);

            if ($count !== null && $count > 0) {
                return $count;
            }
        }

        return null;
    }

    /**
     * Returns {@see null} if the key does not exist.
     *
     * @param non-empty-string $key
     */
    private function tryGetFlag(string $key): ?bool
    {
        $value = $this->tryGetInt($key);

        if ($value === null) {
            return null;
        }

        return $value !== 0;
    }

    /**
     * @param non-empty-string $key
     */
    private function tryGetInt(string $key): ?int
    {
        $value = $this->sysctl->read($key) ?? '';

        // The integers are the native "int" or "int64_t"
        $result = match (\strlen($value)) {
            4 => \unpack('l', $value)[1] ?? null,
            8 => \unpack('q', $value)[1] ?? null,
            default => null,
        };

        if (!\is_int($result)) {
            return null;
        }

        return $result;
    }
}
