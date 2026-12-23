<?php

declare(strict_types=1);

namespace Boson\Bridge\Http\Tests;

use Boson\Bridge\Http\RequestAdapterInterface;
use Boson\Bridge\Http\ResponseAdapterInterface;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Http\ResponseInterface;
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
    public function testRequestAdapterCompatibility(): void
    {
        new class implements RequestAdapterInterface {
            public function createRequest(RequestInterface $request): object {}
        };
    }

    #[ExpectNoAssertions]
    public function testResponseAdapterCompatibility(): void
    {
        new class implements ResponseAdapterInterface {
            public function createResponse(object $response): ResponseInterface {}
        };
    }
}
