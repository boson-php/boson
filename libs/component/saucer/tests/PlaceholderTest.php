<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Testo\Assert;
use Testo\Test;

/**
 * Keeps the suite non-empty until the package gets its own tests.
 */
#[Test]
final class PlaceholderTest
{
    public function testPlaceholder(): void
    {
        Assert::true(true);
    }
}
