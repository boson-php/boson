<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Tests;

use Boson\Contracts\Http\Component\Body\BodyProviderInterface;
use Boson\Contracts\Http\Component\Body\EvolvableBodyProviderInterface;
use Boson\Contracts\Http\Component\Body\MutableBodyProviderInterface;
use Boson\Contracts\Http\Component\EvolvableHeadersInterface;
use Boson\Contracts\Http\Component\Headers\EvolvableHeadersProviderInterface;
use Boson\Contracts\Http\Component\Headers\HeadersProviderInterface;
use Boson\Contracts\Http\Component\Headers\MutableHeadersProviderInterface;
use Boson\Contracts\Http\Component\HeadersInterface;
use Boson\Contracts\Http\Component\Method\EvolvableMethodProviderInterface;
use Boson\Contracts\Http\Component\Method\MethodProviderInterface;
use Boson\Contracts\Http\Component\Method\MutableMethodProviderInterface;
use Boson\Contracts\Http\Component\MethodInterface;
use Boson\Contracts\Http\Component\MutableHeadersInterface;
use Boson\Contracts\Http\Component\StatusCode\EvolvableStatusCodeProviderInterface;
use Boson\Contracts\Http\Component\StatusCode\MutableStatusCodeProviderInterface;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeProviderInterface;
use Boson\Contracts\Http\Component\StatusCodeInterface;
use Boson\Contracts\Http\Component\Url\EvolvableUrlProviderInterface;
use Boson\Contracts\Http\Component\Url\MutableUrlProviderInterface;
use Boson\Contracts\Http\Component\Url\UrlProviderInterface;
use Boson\Contracts\Http\EvolvableMessageInterface;
use Boson\Contracts\Http\EvolvableRequestInterface;
use Boson\Contracts\Http\EvolvableResponseInterface;
use Boson\Contracts\Http\Exception\InvalidComponentArgumentExceptionInterface;
use Boson\Contracts\Http\MessageInterface;
use Boson\Contracts\Http\MutableMessageInterface;
use Boson\Contracts\Http\MutableRequestInterface;
use Boson\Contracts\Http\MutableResponseInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Http\ResponseInterface;
use Boson\Contracts\Uri\UriInterface;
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

            public string $body {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testRequestInterfaceCompatibility(): void
    {
        new class implements RequestInterface {
            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }

            public MethodInterface $method {
                get {}
            }

            public UriInterface $url {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testResponseInterfaceCompatibility(): void
    {
        new class implements ResponseInterface {
            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }

            public StatusCodeInterface $status {
                get {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableMessageInterfaceCompatibility(): void
    {
        new class implements MutableMessageInterface {
            public MutableHeadersInterface $headers {
                get {}
                set(iterable $headers) {}
            }

            public string $body {
                get {}
                set(\Stringable|string $body) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableMessageInterfaceCompatibility(): void
    {
        new class implements EvolvableMessageInterface {
            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }

            public function withHeaders(iterable $headers): self {}

            public function withBody(\Stringable|string $body): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testMutableRequestInterfaceCompatibility(): void
    {
        new class implements MutableRequestInterface {
            public MutableHeadersInterface $headers {
                get {}
                set(iterable $headers) {}
            }

            public string $body {
                get {}
                set(\Stringable|string $body) {}
            }

            public MethodInterface $method {
                get {}
                set(MethodInterface|\Stringable|string $method) {}
            }

            public UriInterface $url {
                get {}
                set(UriInterface|\Stringable|string $url) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableRequestInterfaceCompatibility(): void
    {
        new class implements EvolvableRequestInterface {
            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }

            public MethodInterface $method {
                get {}
            }

            public UriInterface $url {
                get {}
            }

            public function withMethod(MethodInterface|\Stringable|string $method): self {}

            public function withUrl(UriInterface|\Stringable|string $url): self {}

            public function withHeaders(iterable $headers): self {}

            public function withBody(\Stringable|string $body): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testMutableResponseInterfaceCompatibility(): void
    {
        new class implements MutableResponseInterface {
            public MutableHeadersInterface $headers {
                get {}
                set(iterable $headers) {}
            }

            public string $body {
                get {}
                set(\Stringable|string $body) {}
            }

            public StatusCodeInterface $status {
                get {}
                set(StatusCodeInterface|int $status) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableResponseInterfaceCompatibility(): void
    {
        new class implements EvolvableResponseInterface {
            public HeadersInterface $headers {
                get {}
            }

            public string $body {
                get {}
            }

            public StatusCodeInterface $status {
                get {}
            }

            public function withBody(\Stringable|string $body): self {}

            public function withStatus(StatusCodeInterface|int $status): self {}

            public function withHeaders(iterable $headers): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testHeadersInterfaceCompatibility(): void
    {
        new class implements HeadersInterface, \IteratorAggregate {
            public function first(\Stringable|string $name, \Stringable|string|null $default = null): ?string {}

            public function all(\Stringable|string $name): array {}

            public function has(\Stringable|string $name): bool {}

            public function contains(\Stringable|string $name, \Stringable|string $value): bool {}

            public function count(): int {}

            public function toArray(): array {}

            public function getIterator(): \Traversable {}
        };
    }

    #[ExpectNoAssertions]
    public function testMutableHeadersInterfaceCompatibility(): void
    {
        new class implements MutableHeadersInterface, \IteratorAggregate {
            public function first(\Stringable|string $name, \Stringable|string|null $default = null): ?string {}

            public function all(\Stringable|string $name): array {}

            public function has(\Stringable|string $name): bool {}

            public function contains(\Stringable|string $name, \Stringable|string $value): bool {}

            public function count(): int {}

            public function toArray(): array {}

            public function getIterator(): \Traversable {}

            public function set(\Stringable|string $name, iterable|\Stringable|string $values): void {}

            public function add(\Stringable|string $name, \Stringable|string $value): void {}

            public function remove(\Stringable|string $name): void {}

            public function removeAll(): void {}
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableHeadersInterfaceCompatibility(): void
    {
        new class implements EvolvableHeadersInterface, \IteratorAggregate {
            public function first(\Stringable|string $name, \Stringable|string|null $default = null): ?string {}

            public function all(\Stringable|string $name): array {}

            public function has(\Stringable|string $name): bool {}

            public function contains(\Stringable|string $name, \Stringable|string $value): bool {}

            public function count(): int {}

            public function toArray(): array {}

            public function getIterator(): \Traversable {}

            public function withAddedHeader(\Stringable|string $name, \Stringable|string $value): self {}

            public function withHeader(\Stringable|string $name, \Stringable|string|iterable $values): self {}

            public function withoutHeader(\Stringable|string $name): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testMethodInterfaceCompatibility(): void
    {
        new class implements MethodInterface {
            public string $name { get {} }
            public ?bool $isIdempotent { get {} }
            public ?bool $isSafe { get {} }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testStatusCodeInterfaceCompatibility(): void
    {
        new class implements StatusCodeInterface {
            public int $code { get {} }
            public string $reason { get {} }
            public ?StatusCodeCategoryInterface $category { get {} }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toInteger(): int {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testStatusCodeCategoryInterfaceCompatibility(): void
    {
        new class implements StatusCodeCategoryInterface {
            public string $name { get {} }

            public function equals(mixed $other): bool {}

            public function __toString(): string {}

            public function toString(): string {}
        };
    }

    #[ExpectNoAssertions]
    public function testBodyProviderInterfaceCompatibility(): void
    {
        new class implements BodyProviderInterface {
            public string $body { get {} }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableBodyProviderInterfaceCompatibility(): void
    {
        new class implements MutableBodyProviderInterface {
            public string $body {
                get {}
                set(\Stringable|string $body) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableBodyProviderInterfaceCompatibility(): void
    {
        new class implements EvolvableBodyProviderInterface {
            public string $body { get {} }

            public function withBody(\Stringable|string $body): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testHeadersProviderInterfaceCompatibility(): void
    {
        new class implements HeadersProviderInterface {
            public HeadersInterface $headers { get {} }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableHeadersProviderInterfaceCompatibility(): void
    {
        new class implements MutableHeadersProviderInterface {
            public MutableHeadersInterface $headers {
                get {}
                set(iterable $headers) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableHeadersProviderInterfaceCompatibility(): void
    {
        new class implements EvolvableHeadersProviderInterface {
            public HeadersInterface $headers { get {} }

            public function withHeaders(iterable $headers): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testMethodProviderInterfaceCompatibility(): void
    {
        new class implements MethodProviderInterface {
            public MethodInterface $method { get {} }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableMethodProviderInterfaceCompatibility(): void
    {
        new class implements MutableMethodProviderInterface {
            public MethodInterface $method {
                get {}
                set(MethodInterface|\Stringable|string $method) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableMethodProviderInterfaceCompatibility(): void
    {
        new class implements EvolvableMethodProviderInterface {
            public MethodInterface $method { get {} }

            public function withMethod(MethodInterface|\Stringable|string $method): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testUrlProviderInterfaceCompatibility(): void
    {
        new class implements UrlProviderInterface {
            public UriInterface $url { get {} }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableUrlProviderInterfaceCompatibility(): void
    {
        new class implements MutableUrlProviderInterface {
            public UriInterface $url {
                get {}
                set(UriInterface|\Stringable|string $url) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableUrlProviderInterfaceCompatibility(): void
    {
        new class implements EvolvableUrlProviderInterface {
            public UriInterface $url { get {} }

            public function withUrl(UriInterface|\Stringable|string $url): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testStatusCodeProviderInterfaceCompatibility(): void
    {
        new class implements StatusCodeProviderInterface {
            public StatusCodeInterface $status { get {} }
        };
    }

    #[ExpectNoAssertions]
    public function testMutableStatusCodeProviderInterfaceCompatibility(): void
    {
        new class implements MutableStatusCodeProviderInterface {
            public StatusCodeInterface $status {
                get {}
                set(StatusCodeInterface|int $status) {}
            }
        };
    }

    #[ExpectNoAssertions]
    public function testEvolvableStatusCodeProviderInterfaceCompatibility(): void
    {
        new class implements EvolvableStatusCodeProviderInterface {
            public StatusCodeInterface $status { get {} }

            public function withStatus(StatusCodeInterface|int $status): self {}
        };
    }

    #[ExpectNoAssertions]
    public function testInvalidComponentArgumentExceptionInterfaceCompatibility(): void
    {
        new class extends \Exception implements InvalidComponentArgumentExceptionInterface {};
    }
}
