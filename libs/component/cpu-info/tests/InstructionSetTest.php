<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Exception\InvalidInstructionSetException;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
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

    #[DataSet(['avx2'], 'case name')]
    #[DataSet(['AVX2'], 'upper case')]
    #[DataSet(['pni'], 'alias')]
    public function testCustomInstructionSetCannotBeBuiltin(string $name): void
    {
        Expect::exception(InvalidInstructionSetException::class);

        new InstructionSet($name);
    }

    public function testCustomInstructionSet(): void
    {
        $custom = new InstructionSet('AltiVec');

        Assert::same($custom->name, 'altivec');
        Assert::same((string) $custom, 'altivec');
        Assert::false($custom->equals(InstructionSet::AVX));
        Assert::false($custom->equals('altivec'));
        Assert::false(InstructionSet::isBuiltin('altivec'));
        Assert::true(InstructionSet::isBuiltin('pni'));
    }

    public function testUnusedCustomInstructionSetIsNotKept(): void
    {
        $reference = \WeakReference::create(InstructionSet::of('unused'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testCustomInstructionSetIsCreatedOnce(): void
    {
        $custom = InstructionSet::of('altivec');

        Assert::same($custom->name, 'altivec');
        Assert::same(InstructionSet::of('ALTIVEC'), $custom);
        Assert::same(InstructionSet::of($custom), $custom);
        Assert::same(InstructionSet::of('pni'), InstructionSet::SSE3);
        Assert::same(InstructionSet::of(InstructionSet::AVX), InstructionSet::AVX);
    }

    public function testUnknownInstructionSetNameIsCaseInsensitive(): void
    {
        Assert::true(new InstructionSet('VSX')->equals(new InstructionSet('vsx')));
        Assert::false(new InstructionSet('vsx')->equals(new InstructionSet('altivec')));
    }
}
