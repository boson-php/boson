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
        Assert::same(InstructionSet::of($name), $expected);
        Assert::true(InstructionSet::isBuiltin($name));
    }

    #[DataSet(['AVX2'], 'upper case')]
    #[DataSet(['pni'], 'linux sse3 flag')]
    #[DataSet(['sse4_1'], 'linux sse4.1 flag')]
    #[DataSet(['asimd'], 'linux arm64 neon flag')]
    public function testAliasIsNotCase(string $alias): void
    {
        Assert::true(InstructionSet::isBuiltin($alias));
        Assert::null(InstructionSet::tryFrom($alias));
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
            Assert::same(InstructionSet::of(\strtoupper($case->name)), $case);
        }
    }

    public function testInstructionSetWithPredefinedNameIsCreated(): void
    {
        $custom = new InstructionSet('AVX2');

        Assert::same($custom->name, 'avx2');
        Assert::notSame($custom, InstructionSet::AVX2);
        Assert::true($custom->equals(InstructionSet::AVX2));
    }

    public function testEmptyNameIsRejected(): never
    {
        Expect::exception(InvalidInstructionSetException::class);

        InstructionSet::of('');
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
        Assert::notSame(new InstructionSet('altivec'), $custom);
    }

    public function testCustomInstructionSetIsCreatedByFunction(): void
    {
        $expected = null;

        $custom = InstructionSet::of('SHA3', static function (InstructionSet $base) use (&$expected): InstructionSet {
            return $expected = new InstructionSet($base->name);
        });

        Assert::same($custom, $expected);
        Assert::same($custom->name, 'sha3');
        Assert::same(InstructionSet::of('sha3'), $custom);
    }

    public function testKnownInstructionSetIsNotCreatedByFunction(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new InstructionSet('altivec');
        $created = InstructionSet::of('vsx');

        Assert::same(InstructionSet::of($given, $otherwise), $given);
        Assert::same(InstructionSet::of('pni', $otherwise), InstructionSet::SSE3);
        Assert::same(InstructionSet::of('vsx', $otherwise), $created);
    }

    public function testUnknownInstructionSetNameIsCaseInsensitive(): void
    {
        Assert::true(new InstructionSet('VSX')->equals(new InstructionSet('vsx')));
        Assert::false(new InstructionSet('vsx')->equals(new InstructionSet('altivec')));
    }
}
