<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\StandardInterface;
use Testo\Assert\ExpectNoAssertions;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    #[ExpectNoAssertions]
    public function testStandardInterfaceCompatibility(): void
    {
        new class implements StandardInterface {
            public string $name {
                get {}
            }
            public ?StandardInterface $parent {
                get {}
            }

            public function toString(): string {}

            public function equals(mixed $other): bool {}

            public function is(StandardInterface $standard): bool {}

            public function __toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testFamilyInterfaceCompatibility(): void
    {
        new class implements FamilyInterface {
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
    }
}
