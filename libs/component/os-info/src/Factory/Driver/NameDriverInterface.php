<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Provides the name of an operating system.
 */
interface NameDriverInterface
{
    /**
     * @return non-empty-string|null
     */
    public function tryGetName(FamilyInterface $family): ?string;
}
