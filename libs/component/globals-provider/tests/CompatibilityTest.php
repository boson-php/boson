<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\ServerGlobalsProviderInterface;
use Boson\Contracts\Http\RequestInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testServerGlobalsProviderInterfaceCompatibility(): void
    {
        $provider = new class implements ServerGlobalsProviderInterface {
            public function getServerGlobals(RequestInterface $request): array {}
        };

        Assert::instanceOf($provider, ServerGlobalsProviderInterface::class);
    }
}
