<?php

declare(strict_types=1);

namespace Boson\Component\Http\Tests;

use Boson\Component\Http\Component\Headers\HeaderReaderInterface;
use Boson\Component\Http\Component\Headers\ParameterizedHeader;
use Boson\Component\Http\Component\Headers\ParameterizedHeader\ParameterizedHeaderFactoryInterface;
use Boson\Contracts\Http\Component\HeadersInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testHeaderReaderInterfaceCompatibility(): void
    {
        $reader = new class implements HeaderReaderInterface {
            public function read(HeadersInterface $headers): ?object {}
        };

        Assert::instanceOf($reader, HeaderReaderInterface::class);
    }

    public function testHeaderReaderInterfaceAllowsNarrowedResult(): void
    {
        $reader = new class implements HeaderReaderInterface {
            public function read(HeadersInterface $headers): ParameterizedHeader {}
        };

        Assert::instanceOf($reader, HeaderReaderInterface::class);
    }

    public function testParameterizedHeaderFactoryInterfaceCompatibility(): void
    {
        $factory = new class implements ParameterizedHeaderFactoryInterface {
            public function createHeaderFromString(\Stringable|string $header): ParameterizedHeader {}
        };

        Assert::instanceOf($factory, ParameterizedHeaderFactoryInterface::class);
    }
}
