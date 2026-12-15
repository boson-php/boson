<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\OperatingSystem;
use Testo\Assert;
use Testo\Test;

#[Test]
final class OperatingSystemTest
{
    /**
     * The version is optional like of the rolling release of Arch Linux.
     */
    public function testOptionalInformationIsEmptyByDefault(): void
    {
        $os = new OperatingSystem(family: Family::Linux, name: 'Arch Linux');

        Assert::null($os->version);
        Assert::null($os->codename);
        Assert::null($os->edition);
    }
}
