<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\AESDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\AVX2Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\AVX512FDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\AVXDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\DetectorInterface;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\EM64TDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\F16CDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\FMA3Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\MMXDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\POPCNTDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSE2Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSE3Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSE41Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSE42Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSEDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\SSSE3Detector;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\VendorDetector;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\CpuInfo\Tests\Stub\RecordingExecutor;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

/**
 * Validates the hand-written machine code of the detectors without
 * executing it, so it runs on any CPU: the failed branches are not
 * executed on the CI runners, which support all the checked features.
 */
#[Test]
final class DetectorMachineCodeTest
{
    /**
     * The length of each instruction used by the detectors, by its
     * opcode (the first byte, or the first two for the 0x0F prefix).
     */
    private const array LENGTHS = [
        "\x53" => 1,        // push rbx
        "\x5B" => 1,        // pop rbx
        "\xC3" => 1,        // ret
        "\xB8" => 5,        // mov eax, imm32
        "\xB9" => 5,        // mov ecx, imm32
        "\x31" => 2,        // xor r32, r32
        "\x89" => 2,        // mov r32, r32
        "\x25" => 5,        // and eax, imm32
        "\x3D" => 5,        // cmp eax, imm32
        "\x81" => 6,        // and/cmp r32, imm32
        "\x83" => 3,        // and/cmp r32, imm8
        "\x72" => 2,        // jb rel8
        "\x73" => 2,        // jnc rel8
        "\x74" => 2,        // jz rel8
        "\x75" => 2,        // jne rel8
        "\x0F\xA2" => 2,    // cpuid
        "\x0F\x01" => 3,    // xgetbv
        "\x0F\xBA" => 4,    // bt r32, imm8
        "\x0F\x92" => 3,    // setc r8
    ];

    private const array JUMPS = ["\x72", "\x73", "\x74", "\x75"];

    /**
     * The "fail" label: xor eax, eax; pop rbx; ret.
     */
    private const string FAIL = "\x31\xC0\x5B\xC3";

    /**
     * @return iterable<non-empty-string, array{DetectorInterface, InstructionSetInterface}>
     */
    public static function detectors(): iterable
    {
        yield 'mmx' => [new MMXDetector(), InstructionSet::MMX];
        yield 'sse' => [new SSEDetector(), InstructionSet::SSE];
        yield 'sse2' => [new SSE2Detector(), InstructionSet::SSE2];
        yield 'sse3' => [new SSE3Detector(), InstructionSet::SSE3];
        yield 'ssse3' => [new SSSE3Detector(), InstructionSet::SSSE3];
        yield 'sse4.1' => [new SSE41Detector(), InstructionSet::SSE4_1];
        yield 'sse4.2' => [new SSE42Detector(), InstructionSet::SSE4_2];
        yield 'fma3' => [new FMA3Detector(), InstructionSet::FMA3];
        yield 'avx' => [new AVXDetector(), InstructionSet::AVX];
        yield 'avx2' => [new AVX2Detector(), InstructionSet::AVX2];
        yield 'avx512f' => [new AVX512FDetector(), InstructionSet::AVX512F];
        yield 'aes' => [new AESDetector(), InstructionSet::AES];
        yield 'em64t' => [new EM64TDetector(), InstructionSet::EM64T];
        yield 'popcnt' => [new POPCNTDetector(), InstructionSet::POPCNT];
        yield 'f16c' => [new F16CDetector(), InstructionSet::F16C];
    }

    #[DataProvider('detectors')]
    public function testResultIsMapped(DetectorInterface $detector, InstructionSetInterface $expected): void
    {
        Assert::same($detector->detect(new RecordingExecutor(1)), $expected);
        Assert::null($detector->detect(new RecordingExecutor(0)));
    }

    /**
     * Each byte belongs to a known instruction.
     */
    #[DataProvider('detectors')]
    public function testCodeIsDecoded(DetectorInterface $detector): void
    {
        $code = self::compile($detector);
        $offsets = self::decode($code);

        Assert::same(\array_key_last($offsets) + $offsets[\array_key_last($offsets)], \strlen($code));
    }

    /**
     * Each jump of the detectors leads to the "fail" label at the end of
     * the code, so an instruction added without fixing the offsets is found.
     */
    #[DataProvider('detectors')]
    public function testJumpsLandOnFailLabel(DetectorInterface $detector): void
    {
        $code = self::compile($detector);
        $offsets = self::decode($code);
        $fail = \strlen($code) - \strlen(self::FAIL);

        foreach ($offsets as $offset => $length) {
            if (!\in_array($code[$offset], self::JUMPS, true)) {
                continue;
            }

            Assert::same(\substr($code, $fail), self::FAIL, 'The code with jumps must end with the "fail" label');

            $target = $offset + $length + \unpack('c', $code[$offset + 1])[1];

            Assert::same($target, $fail, \sprintf(
                'The jump at 0x%02X targets 0x%02X instead of the "fail" label at 0x%02X',
                $offset,
                $target,
                $fail,
            ));
        }
    }

    /**
     * The rbx is callee-saved in both Windows x64 and System V ABI,
     * and the CPUID overwrites it.
     */
    #[DataProvider('detectors')]
    public function testRbxIsPreserved(DetectorInterface $detector): void
    {
        $code = self::compile($detector);
        $offsets = self::decode($code);

        Assert::same($code[0], "\x53", 'The code must start with the "push rbx"');

        $previous = null;

        foreach ($offsets as $offset => $length) {
            if ($code[$offset] === "\xC3") {
                Assert::same($previous, "\x5B", \sprintf('The "ret" at 0x%02X must follow the "pop rbx"', $offset));
            }

            $previous = $code[$offset];
        }
    }

    /**
     * macOS enables the AVX-512 states of the thread lazily, so only
     * the XMM and YMM states are checked there.
     */
    public function testAvx512StateDependsOnSystem(): void
    {
        $executor = new RecordingExecutor();

        new AVX512FDetector()->detect($executor);

        $state = \pack('V', 0xE6);

        if (\PHP_OS_FAMILY === 'Darwin') {
            $state = \pack('V', 0x06);
        }

        Assert::string($executor->code[0])->contains("\x25" . $state . "\x3D" . $state);
    }

    /**
     * Each register of the vendor is read by its own function, which
     * preserves the rbx overwritten by the CPUID.
     */
    public function testVendorCodeIsDecoded(): void
    {
        $executor = new RecordingExecutor();

        new VendorDetector()->detect($executor);

        Assert::count($executor->code, 3);

        foreach ($executor->code as $code) {
            $offsets = self::decode($code);

            Assert::same(\array_key_last($offsets) + $offsets[\array_key_last($offsets)], \strlen($code));
            Assert::same($code[0], "\x53");
            Assert::same(\substr($code, -2), "\x5B\xC3");
        }

        Assert::same(\array_map(static fn(string $code): string => \substr($code, -4, 2), $executor->code), [
            "\x89\xD8", // mov eax, ebx
            "\x89\xD0", // mov eax, edx
            "\x89\xC8", // mov eax, ecx
        ]);
    }

    public function testDetectorsSupportOnlyNativeAmd64(): void
    {
        $native = \PHP_INT_SIZE === 8
            && \in_array(\strtolower(\php_uname('m')), ['x86_64', 'amd64', 'x64'], true);

        foreach (self::detectors() as [$detector]) {
            Assert::same($detector->isSupported(Architecture::Amd64), $native);
            Assert::false($detector->isSupported(Architecture::x86));
            Assert::false($detector->isSupported(Architecture::Arm64));
        }
    }

    private static function compile(DetectorInterface $detector): string
    {
        $executor = new RecordingExecutor();

        $detector->detect($executor);

        Assert::count($executor->code, 1);

        return $executor->code[0];
    }

    /**
     * @return non-empty-array<int<0, max>, int<1, max>> The length of each
     *         instruction by its offset
     */
    private static function decode(string $code): array
    {
        $offsets = [];

        for ($offset = 0; $offset < \strlen($code); $offset += $length) {
            $opcode = $code[$offset];

            if ($opcode === "\x0F") {
                $opcode .= $code[$offset + 1] ?? '';
            }

            if (!isset(self::LENGTHS[$opcode])) {
                Assert::fail(\sprintf('Unknown opcode %s at 0x%02X', \bin2hex($opcode), $offset));
            }

            $length = self::LENGTHS[$opcode];
            $offsets[$offset] = $length;
        }

        Assert::notBlank($offsets);

        return $offsets;
    }
}
