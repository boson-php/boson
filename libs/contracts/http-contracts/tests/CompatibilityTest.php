<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Tests;

use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\Component\ProtocolInterface;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Boson\Contracts\Http\Exception\HttpExceptionInterface;
use Boson\Contracts\Http\Exception\InvalidComponentArgumentExceptionInterface;
use Boson\Contracts\Http\IncomingRequestInterface;
use Boson\Contracts\Http\MessageInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Http\ResponseInterface;
use Boson\Contracts\Uri\UrlInterface;
use Boson\Contracts\ValueObject\IntValueObjectInterface;
use Boson\Contracts\ValueObject\StringValueObjectInterface;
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
    public function testMessageInterfaceCompatibility(): void
    {
        new class implements MessageInterface {
            public HeadersInterface $headers {
                get {}
            }

            public mixed $body {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testRequestInterfaceCompatibility(): void
    {
        new class implements RequestInterface {
            public MethodInterface $method {
                get {}
            }

            public UrlInterface $url {
                get {}
            }

            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testIncomingRequestInterfaceCompatibility(): void
    {
        new class implements IncomingRequestInterface {
            public MethodInterface $method {
                get {}
            }

            public UrlInterface $url {
                get {}
            }

            public ProtocolInterface $protocol {
                get {}
            }

            public string|\Stringable $remoteAddress {
                get {}
            }

            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }
        };
    }

    public function testIncomingRequestInterfaceIsRequest(): void
    {
        Assert::true(\is_subclass_of(IncomingRequestInterface::class, RequestInterface::class));
    }

    public function testRequestInterfaceIsMessage(): void
    {
        Assert::true(\is_subclass_of(RequestInterface::class, MessageInterface::class));
    }

    #[ExpectNoAssertions]
    public function testResponseInterfaceCompatibility(): void
    {
        new class implements ResponseInterface {
            public StatusCodeInterface $status {
                get {}
            }

            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }
        };
    }

    public function testResponseInterfaceIsMessage(): void
    {
        Assert::true(\is_subclass_of(ResponseInterface::class, MessageInterface::class));
    }

    #[ExpectNoAssertions]
    public function testHeadersInterfaceCompatibility(): void
    {
        new class implements HeadersInterface, \IteratorAggregate {
            public function first(string $name, string|\Stringable|null $default = null): string|\Stringable|null {}

            public function all(string $name): array {}

            public function has(string $name): bool {}

            public function contains(string $name, string $value): bool {}

            public function toArray(): array {}

            public function count(): int {}

            public function getIterator(): \Traversable {}
        };
    }

    public function testHeadersInterfaceIsCountableTraversable(): void
    {
        Assert::true(\is_subclass_of(HeadersInterface::class, \Countable::class));
        Assert::true(\is_subclass_of(HeadersInterface::class, \Traversable::class));
    }

    #[ExpectNoAssertions]
    public function testMethodInterfaceCompatibility(): void
    {
        new class implements MethodInterface {
            public string $name {
                get {}
            }

            public ?bool $isIdempotent {
                get {}
            }

            public ?bool $isSafe {
                get {}
            }

            public function equals(mixed $other): bool {}

            public function toString(): string {}

            public function __toString(): string {}
        };
    }

    public function testMethodInterfaceIsStringableStringValueObject(): void
    {
        Assert::true(\is_subclass_of(MethodInterface::class, StringValueObjectInterface::class));
        Assert::true(\is_subclass_of(MethodInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testProtocolInterfaceCompatibility(): void
    {
        new class implements ProtocolInterface {
            public string $name {
                get {}
            }

            public ?string $version {
                get {}
            }

            public function equals(mixed $other): bool {}

            public function toString(): string {}

            public function __toString(): string {}
        };
    }

    public function testProtocolInterfaceIsStringableStringValueObject(): void
    {
        Assert::true(\is_subclass_of(ProtocolInterface::class, StringValueObjectInterface::class));
        Assert::true(\is_subclass_of(ProtocolInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testStatusCodeCategoryInterfaceCompatibility(): void
    {
        new class implements StatusCodeCategoryInterface {
            public string $name {
                get {}
            }

            public ?bool $isError {
                get {}
            }

            public function equals(mixed $other): bool {}

            public function toString(): string {}

            public function __toString(): string {}
        };
    }

    public function testStatusCodeCategoryInterfaceIsStringableStringValueObject(): void
    {
        Assert::true(\is_subclass_of(StatusCodeCategoryInterface::class, StringValueObjectInterface::class));
        Assert::true(\is_subclass_of(StatusCodeCategoryInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testStatusCodeInterfaceCompatibility(): void
    {
        new class implements StatusCodeInterface {
            public int $code {
                get {}
            }

            public ?string $reason {
                get {}
            }

            public ?StatusCodeCategoryInterface $category {
                get {}
            }

            public function equals(mixed $other): bool {}

            public function toInteger(): int {}

            public function __toString(): string {}
        };
    }

    public function testStatusCodeInterfaceIsStringableIntValueObject(): void
    {
        Assert::true(\is_subclass_of(StatusCodeInterface::class, IntValueObjectInterface::class));
        Assert::true(\is_subclass_of(StatusCodeInterface::class, \Stringable::class));
    }

    #[ExpectNoAssertions]
    public function testInvalidComponentArgumentExceptionInterfaceCompatibility(): void
    {
        new class extends \Exception implements InvalidComponentArgumentExceptionInterface {};
    }

    public function testInvalidComponentArgumentExceptionIsHttpException(): void
    {
        Assert::true(\is_subclass_of(InvalidComponentArgumentExceptionInterface::class, HttpExceptionInterface::class));
    }
}
