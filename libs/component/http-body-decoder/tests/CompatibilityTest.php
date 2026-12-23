<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Tests;

use Boson\Component\Http\Body\BodyDecoderInterface;
use Boson\Component\Http\Body\Exception\BodyDecoderException;
use Boson\Component\Http\Body\SpecializedBodyDecoderInterface;
use Boson\Contracts\Http\Exception\HttpExceptionInterface;
use Boson\Contracts\Http\MessageInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testBodyDecoderInterfaceCompatibility(): void
    {
        $decoder = new class implements BodyDecoderInterface {
            public function decode(MessageInterface $message): mixed {}
        };

        Assert::instanceOf($decoder, BodyDecoderInterface::class);
    }

    public function testBodyDecoderInterfaceAllowsNarrowedResult(): void
    {
        $decoder = new class implements BodyDecoderInterface {
            public function decode(MessageInterface $message): array {}
        };

        Assert::instanceOf($decoder, BodyDecoderInterface::class);
    }

    public function testSpecializedBodyDecoderInterfaceCompatibility(): void
    {
        $decoder = new class implements SpecializedBodyDecoderInterface {
            public function decode(MessageInterface $message): mixed {}

            public function isDecodable(MessageInterface $message): bool {}
        };

        Assert::instanceOf($decoder, BodyDecoderInterface::class);
    }

    public function testBodyDecoderExceptionIsHttpException(): void
    {
        Assert::true(\is_subclass_of(BodyDecoderException::class, HttpExceptionInterface::class));
    }
}
