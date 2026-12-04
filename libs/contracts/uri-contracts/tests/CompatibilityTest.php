<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Tests;

use Boson\Contracts\Uri\Component\AuthorityInterface;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\Component\UriComponentInterface;
use Boson\Contracts\Uri\Component\UserInfoInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Contracts\Uri\UrlInterface;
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
    public function testUriInterfaceCompatibility(): void
    {
        new class implements UriInterface {
            public ?SchemeInterface $scheme {
                get {
                }
            }
            public ?AuthorityInterface $authority {
                get {
                }
            }
            public PathInterface $path {
                get {
                }
            }
            public ?QueryInterface $query {
                get {
                }
            }
            public ?string $fragment {
                get {
                }
            }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    public function testUrlInterfaceIsUriInterface(): void
    {
        Assert::true(\is_subclass_of(UrlInterface::class, UriInterface::class));
    }

    public function testUriInterfaceIsStringable(): void
    {
        Assert::true(\is_subclass_of(UriInterface::class, \Stringable::class));
    }

    public function testUriComponentInterfaceIsStringable(): void
    {
        Assert::true(\is_subclass_of(UriComponentInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testUrlInterfaceCompatibility(): void
    {
        new class implements UrlInterface {
            public SchemeInterface $scheme {
                get {
                }
            }
            public ?AuthorityInterface $authority {
                get {
                }
            }
            public PathInterface $path {
                get {
                }
            }
            public ?QueryInterface $query {
                get {
                }
            }
            public ?string $fragment {
                get {
                }
            }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testSchemeInterfaceCompatibility(): void
    {
        new class implements SchemeInterface {
            public string $name {
                get {
                }
            }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testAuthorityInterfaceCompatibility(): void
    {
        new class implements AuthorityInterface {
            public ?UserInfoInterface $userInfo {
                get {
                }
            }
            public string $host {
                get {
                }
            }
            public ?int $port {
                get {
                }
            }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testPathInterfaceCompatibility(): void
    {
        new class implements PathInterface, \IteratorAggregate {
            public bool $isAbsolute {
                get {
                }
            }
            public bool $isEmpty {
                get {
                }
            }
            public string $absolute {
                get {
                }
            }
            public string $relative {
                get {
                }
            }

            public function at(int $index): ?string {}

            public function contains(string $segment): bool {}

            public function offsetExists(mixed $offset): bool {}

            public function offsetGet(mixed $offset): mixed {}

            public function offsetSet(mixed $offset, mixed $value): void {}

            public function offsetUnset(mixed $offset): void {}

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}

            public function count(): int {}

            public function getIterator(): \Traversable {}
        };
    }

    #[ExpectNoAssertions]
    public function testQueryInterfaceCompatibility(): void
    {
        new class implements QueryInterface, \IteratorAggregate {
            public function has(string $name): bool {}

            public function get(string $name, ?string $default = null): ?string {}

            public function getAsInt(string $name, ?int $default = null): ?int {}

            public function getAsBool(string $name, ?bool $default = null): ?bool {}

            public function getAsArray(string $name, array $default = []): array {}

            public function toArray(): array {}

            public function offsetExists(mixed $offset): bool {}

            public function offsetGet(mixed $offset): mixed {}

            public function offsetSet(mixed $offset, mixed $value): void {}

            public function offsetUnset(mixed $offset): void {}

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}

            public function count(): int {}

            public function getIterator(): \Traversable {}
        };
    }

    #[ExpectNoAssertions]
    public function testUserInfoInterfaceCompatibility(): void
    {
        new class implements UserInfoInterface {
            public string $username {
                get {
                }
            }
            public ?string $password {
                get {
                }
            }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }
}
