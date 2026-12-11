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
    public function testNameIsResolved(string $name, InstructionSetInterface $expected): void
    {
        Assert::same(InstructionSet::from($name), $expected);
    }

    public function testUnknownNameIsRejected(): void
    {
        Assert::null(InstructionSet::tryFrom('neon'));

        try {
            InstructionSet::from('neon');
        } catch (\ValueError $e) {
            Assert::string($e->getMessage())->contains('neon');

            return;
        }

        Assert::fail('ValueError is not thrown');
    }

    public function testCasesAreUnique(): void
    {
        $names = \array_map(static fn(InstructionSetInterface $set): string => $set->name, InstructionSet::cases());

        Assert::same($names, \array_values(\array_unique($names)));
        Assert::count($names, 15);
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
}
