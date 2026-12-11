<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Returns the family of the {@see Family::createFromGlobals()},
 * so it is detected once per process.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\OsInfo
 */
final readonly class GlobalsFamilyFactory implements FamilyFactoryInterface
{
    public function createFamily(): FamilyInterface
    {
        return Family::createFromGlobals();
    }
}
