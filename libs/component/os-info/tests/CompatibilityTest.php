<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\FamilyInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testFamilyInterfaceCompatibility(): void
    {
        $family = new class implements FamilyInterface {
            public string $name {
                get {}
            }
            public ?FamilyInterface $parent {
                get {}
            }

            public function toString(): string {}

            public function equals(mixed $other): bool {}

            public function is(FamilyInterface $family): bool {}

            public function __toString(): string {}
        };

        Assert::instanceOf($family, FamilyInterface::class);
    }
}
