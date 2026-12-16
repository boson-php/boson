<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Testo\Assert;
use Testo\Test;

/**
 * The static analysis resolves a predefined case to the type of its class
 * constant only in case of the constant is listed as a dynamic one, so
 * the list must not diverge from the class constants.
 */
#[Test]
final class ConstantsSyncTest
{
    private const string EXTENSION = __DIR__ . '/../extension.neon';

    public function testArchitectureExtensionMatchesCases(): void
    {
        Assert::same(self::dynamicConstantNames(Architecture::class), self::constantNames(Architecture::class, ArchitectureInterface::class));
    }

    public function testInstructionSetExtensionMatchesCases(): void
    {
        Assert::same(self::dynamicConstantNames(InstructionSet::class), self::constantNames(InstructionSet::class, InstructionSetInterface::class));
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private static function dynamicConstantNames(string $class): array
    {
        $contents = \file_get_contents(self::EXTENSION);

        if ($contents === false) {
            Assert::fail(\sprintf('Could not read the %s', self::EXTENSION));
        }

        \preg_match_all('/^\s+- ' . \preg_quote($class, '/') . '::(\w+)$/m', $contents, $matches);

        return $matches[1];
    }

    /**
     * @param class-string $class
     * @param class-string $type
     *
     * @return list<string>
     */
    private static function constantNames(string $class, string $type): array
    {
        $result = [];

        foreach (new \ReflectionClass($class)->getReflectionConstants(\ReflectionClassConstant::IS_PUBLIC) as $constant) {
            if ($constant->getValue() instanceof $type) {
                $result[] = $constant->name;
            }
        }

        return $result;
    }
}
