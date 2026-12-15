<?php

declare(strict_types=1);

namespace Boson\Component\GlobalsProvider\Tests;

use Boson\Component\GlobalsProvider\EmptyServerGlobalsProvider;
use Boson\Component\Http\Request;
use Testo\Assert;
use Testo\Test;

#[Test]
final class EmptyServerGlobalsProviderTest
{
    public function testNothingIsProvided(): void
    {
        $provider = new EmptyServerGlobalsProvider();

        Assert::same($provider->getServerGlobals(new Request()), []);
    }
}
