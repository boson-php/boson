<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver\Windows;

use Boson\Component\OsInfo\Factory\Driver\Windows\ProductName;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class ProductNameTest
{
    #[DataSet(['Windows 11 Pro', 'Windows 11', 'Pro'], 'windows 11')]
    #[DataSet(['Windows 11', 'Windows 11', null], 'without edition')]
    #[DataSet(['Windows 10 Enterprise LTSC 2021', 'Windows 10', 'Enterprise LTSC 2021'], 'multiword edition')]
    #[DataSet(['Windows 8.1 Pro', 'Windows 8.1', 'Pro'], 'minor version')]
    #[DataSet(['Windows 7 Ultimate', 'Windows 7', 'Ultimate'], 'windows 7')]
    #[DataSet(['Windows Server 2022 Datacenter', 'Windows Server 2022', 'Datacenter'], 'server')]
    #[DataSet(['Windows Server 2008 R2 Enterprise', 'Windows Server 2008 R2', 'Enterprise'], 'server r2')]
    #[DataSet(['Windows Vista Business', 'Windows Vista', 'Business'], 'vista')]
    #[DataSet(['  Windows 11 Home  ', 'Windows 11', 'Home'], 'whitespace')]
    #[DataSet(['ReactOS', 'ReactOS', null], 'unknown format')]
    public function testProductNameIsSplit(string $product, string $name, ?string $edition): void
    {
        $result = ProductName::tryParse($product);

        Assert::notNull($result);
        Assert::same($result->name, $name);
        Assert::same($result->edition, $edition);
    }

    public function testEmptyProductNameIsIgnored(): void
    {
        Assert::null(ProductName::tryParse(''));
        Assert::null(ProductName::tryParse('   '));
    }
}
