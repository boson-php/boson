<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Factory\Tests;

use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Component\QueryInterface;
use Boson\Contracts\Uri\Component\SchemeInterface;
use Boson\Contracts\Uri\Factory\Component\UriPathFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriQueryFactoryInterface;
use Boson\Contracts\Uri\Factory\Component\UriSchemeFactoryInterface;
use Boson\Contracts\Uri\Factory\UriFactoryInterface;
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
    public function testUriFactoryInterfaceCompatibility(): void
    {
        new class implements UriFactoryInterface {
            public function createUriFromString(\Stringable|string $uri): UriInterface {}
        };
    }

    #[ExpectNoAssertions]
    public function testSchemeFactoryInterfaceCompatibility(): void
    {
        new class implements UriSchemeFactoryInterface {
            public function createSchemeFromString(\Stringable|string $scheme): SchemeInterface {}
        };
    }

    #[ExpectNoAssertions]
    public function testQueryFactoryInterfaceCompatibility(): void
    {
        new class implements UriQueryFactoryInterface {
            public function createQueryFromString(\Stringable|string $query): QueryInterface {}
        };
    }

    #[ExpectNoAssertions]
    public function testPathFactoryInterfaceCompatibility(): void
    {
        new class implements UriPathFactoryInterface {
            public function createPathFromString(\Stringable|string $path): PathInterface {}
        };
    }
}
