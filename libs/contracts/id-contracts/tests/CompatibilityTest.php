<?php

declare(strict_types=1);

namespace Boson\Contracts\Id\Tests;

use Boson\Contracts\Id\IdentifiableInterface;
use Boson\Contracts\Id\IdInterface;
use Boson\Contracts\Id\IntIdInterface;
use Boson\Contracts\Id\StringIdInterface;
use Boson\Contracts\ValueObject\IntValueObjectInterface;
use Boson\Contracts\ValueObject\StringValueObjectInterface;
use Boson\Contracts\ValueObject\ValueObjectInterface;
use Testo\Assert;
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
    public function testIdInterfaceCompatibility(): void
    {
        new class implements IdInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}
        };
    }

    public function testIdInterfaceIsStringableValueObject(): void
    {
        Assert::true(\is_subclass_of(IdInterface::class, ValueObjectInterface::class));
        Assert::true(\is_subclass_of(IdInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testStringIdInterfaceCompatibility(): void
    {
        new class implements StringIdInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    public function testStringIdInterfaceIsStringValueObjectAndId(): void
    {
        Assert::true(\is_subclass_of(StringIdInterface::class, IdInterface::class));
        Assert::true(\is_subclass_of(StringIdInterface::class, StringValueObjectInterface::class));
    }

    #[ExpectNoAssertions]
    public function testIntIdInterfaceCompatibility(): void
    {
        new class implements IntIdInterface {
            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toInteger(): int {}
        };
    }

    public function testIntIdInterfaceIsIntValueObjectAndId(): void
    {
        Assert::true(\is_subclass_of(IntIdInterface::class, IdInterface::class));
        Assert::true(\is_subclass_of(IntIdInterface::class, IntValueObjectInterface::class));
    }

    #[ExpectNoAssertions]
    public function testIdentifiableInterfaceCompatibility(): void
    {
        new class implements IdentifiableInterface {
            public IdInterface $id {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testIdentifiableInterfaceWithNarrowedIdCompatibility(): void
    {
        new class implements IdentifiableInterface {
            public IntIdInterface $id {
                get {}
            }
        };
    }
}
