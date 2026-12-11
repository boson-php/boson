<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class InstructionSetTest
{
    #[DataSet(['sse4.1', InstructionSet::SSE4_1], 'dotted name')]
    #[DataSet(['SSE4_1', InstructionSet::SSE4_1], 'linux flag')]
    #[DataSet(['pni', InstructionSet::SSE3], 'linux sse3 flag')]
    #[DataSet(['fma', InstructionSet::FMA3], 'linux fma flag')]
    #[DataSet(['AVX512F', InstructionSet::AVX512F], 'upper case')]
    #[DataSet(['asimd', InstructionSet::NEON], 'linux arm64 neon flag')]
    #[DataSet(['AdvSIMD', InstructionSet::NEON], 'macos neon key')]
    #[DataSet(['crc32', InstructionSet::CRC32], 'arm crc32 flag')]
    public function testNameIsResolved(string $name, InstructionSetInterface $expected): void
    {
        Assert::same(InstructionSet::from($name), $expected);
    }

    public function testUnknownNameIsRejected(): void
    {
        Assert::null(InstructionSet::tryFrom('altivec'));

        try {
            InstructionSet::from('altivec');
        } catch (\ValueError $e) {
            Assert::string($e->getMessage())->contains('altivec');

            return;
        }

        Assert::fail('ValueError is not thrown');
    }

    public function testCasesAreUnique(): void
    {
        $names = \array_map(static fn(InstructionSetInterface $set): string => $set->name, InstructionSet::cases());

        Assert::same($names, \array_values(\array_unique($names)));
        Assert::count($names, 19);
    }

    public function testEachCaseIsResolvedByItsName(): void
    {
        foreach (InstructionSet::cases() as $case) {
            Assert::same(InstructionSet::from($case->name), $case);
        }
    }

    public function testCustomInstructionSetEqualsBuiltinWithSameName(): void
    {
        $custom = new InstructionSet('avx2');

        Assert::true($custom->equals(InstructionSet::AVX2));
        Assert::false($custom->equals(InstructionSet::AVX));
        Assert::same((string) $custom, 'avx2');
    }

    /**
     * The alias and the case of the name are resolved like
     * in the {@see InstructionSet::tryFrom()}.
     */
    #[DataSet(['AVX2'], 'upper case')]
    #[DataSet(['Avx2'], 'mixed case')]
    public function testCustomInstructionSetIsCaseInsensitive(string $name): void
    {
        Assert::true(new InstructionSet($name)->equals(InstructionSet::AVX2));
        Assert::true(InstructionSet::AVX2->equals(new InstructionSet($name)));
    }

    #[DataSet(['pni', InstructionSet::SSE3], 'linux sse3 flag')]
    #[DataSet(['sse4_2', InstructionSet::SSE4_2], 'linux sse4.2 flag')]
    #[DataSet(['FMA', InstructionSet::FMA3], 'upper case fma flag')]
    public function testCustomInstructionSetWithAliasEqualsBuiltin(string $name, InstructionSetInterface $expected): void
    {
        Assert::true(new InstructionSet($name)->equals($expected));
        Assert::false(new InstructionSet($name)->equals(InstructionSet::AVX));
    }

    public function testUnknownInstructionSetNameIsCaseInsensitive(): void
    {
        Assert::true(new InstructionSet('NEON')->equals(new InstructionSet('neon')));
        Assert::false(new InstructionSet('neon')->equals(new InstructionSet('sve')));
    }
}
