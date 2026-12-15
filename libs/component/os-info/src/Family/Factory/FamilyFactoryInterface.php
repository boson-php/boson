<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family\Factory;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Creates the family of an operating system.
 */
interface FamilyFactoryInterface
{
    public function createFamily(): FamilyInterface;
}
