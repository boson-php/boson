<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfo;

/**
 * The names of the ARM processors by the "CPU implementer" and the
 * "CPU part" of the "/proc/cpuinfo", which does not provide the name
 * of the 64-bit ARM processors.
 *
 * @link https://github.com/util-linux/util-linux/blob/master/sys-utils/lscpu-arm.c
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class ArmProcessorTable
{
    /**
     * @var array<non-empty-lowercase-string, non-empty-string>
     */
    private const array IMPLEMENTERS = [
        '0x41' => 'ARM',
        '0x42' => 'Broadcom',
        '0x43' => 'Cavium',
        '0x44' => 'DEC',
        '0x46' => 'Fujitsu',
        '0x48' => 'HiSilicon',
        '0x49' => 'Infineon',
        '0x4d' => 'Motorola/Freescale',
        '0x4e' => 'NVIDIA',
        '0x50' => 'APM',
        '0x51' => 'Qualcomm',
        '0x53' => 'Samsung',
        '0x56' => 'Marvell',
        '0x61' => 'Apple',
        '0x66' => 'Faraday',
        '0x69' => 'Intel',
        '0x6d' => 'Microsoft',
        '0x70' => 'Phytium',
        '0xc0' => 'Ampere',
    ];

    /**
     * @var array<non-empty-lowercase-string, array<non-empty-lowercase-string, non-empty-string>>
     */
    private const array PARTS = [
        '0x41' => [
            '0xb76' => 'ARM1176',
            '0xc07' => 'Cortex-A7',
            '0xc08' => 'Cortex-A8',
            '0xc09' => 'Cortex-A9',
            '0xc0f' => 'Cortex-A15',
            '0xd03' => 'Cortex-A53',
            '0xd04' => 'Cortex-A35',
            '0xd05' => 'Cortex-A55',
            '0xd07' => 'Cortex-A57',
            '0xd08' => 'Cortex-A72',
            '0xd09' => 'Cortex-A73',
            '0xd0a' => 'Cortex-A75',
            '0xd0b' => 'Cortex-A76',
            '0xd0c' => 'Neoverse-N1',
            '0xd0d' => 'Cortex-A77',
            '0xd40' => 'Neoverse-V1',
            '0xd41' => 'Cortex-A78',
            '0xd44' => 'Cortex-X1',
            '0xd46' => 'Cortex-A510',
            '0xd47' => 'Cortex-A710',
            '0xd48' => 'Cortex-X2',
            '0xd49' => 'Neoverse-N2',
            '0xd4b' => 'Cortex-A78C',
            '0xd4f' => 'Neoverse-V2',
            '0xd80' => 'Cortex-A520',
            '0xd81' => 'Cortex-A720',
            '0xd82' => 'Cortex-X4',
        ],
        '0xc0' => [
            '0xac3' => 'Ampere-1',
            '0xac4' => 'Ampere-1a',
        ],
    ];

    /**
     * @param string $implementer The "CPU implementer" (like "0x41")
     *
     * @return non-empty-string|null
     */
    public static function tryGetVendor(string $implementer): ?string
    {
        return self::IMPLEMENTERS[\strtolower($implementer)] ?? null;
    }

    /**
     * @param string $implementer The "CPU implementer" (like "0x41")
     * @param string $part The "CPU part" (like "0xd08")
     *
     * @return non-empty-string|null
     */
    public static function tryGetName(string $implementer, string $part): ?string
    {
        return self::PARTS[\strtolower($implementer)][\strtolower($part)] ?? null;
    }
}
