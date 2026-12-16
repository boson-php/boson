<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;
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

    public function testFamilyExtensionMatchesCases(): void
    {
        $contents = \file_get_contents(self::EXTENSION);

        if ($contents === false) {
            Assert::fail(\sprintf('Could not read the %s', self::EXTENSION));
        }

        \preg_match_all('/^\s+- ' . \preg_quote(Family::class, '/') . '::(\w+)$/m', $contents, $matches);

        Assert::same($matches[1], self::constantNames());
    }

    /**
     * @return list<string>
     */
    private static function constantNames(): array
    {
        $result = [];

        foreach (new \ReflectionClass(Family::class)->getReflectionConstants(\ReflectionClassConstant::IS_PUBLIC) as $constant) {
            if ($constant->getValue() instanceof FamilyInterface) {
                $result[] = $constant->name;
            }
        }

        return $result;
    }
}
