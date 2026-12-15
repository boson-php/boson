<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Provides the codename of an operating system.
 */
interface CodenameDriverInterface
{
    /**
     * @return non-empty-string|null
     */
    public function tryGetCodename(FamilyInterface $family): ?string;
}
