<?php

declare(strict_types=1);

namespace Boson\Contracts\ValueObject\Tests;

use Boson\Contracts\ValueObject\IntValueObjectInterface;
use Boson\Contracts\ValueObject\StringValueObjectInterface;
use Boson\Contracts\ValueObject\ValueObjectInterface;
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
    public function testValueObjectInterfaceCompatibility(): void
    {
        new class implements ValueObjectInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testStringValueObjectInterfaceCompatibility(): void
    {
        new class implements StringValueObjectInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testIntValueObjectInterfaceCompatibility(): void
    {
        new class implements IntValueObjectInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toInteger(): int {}
        };
    }
}
