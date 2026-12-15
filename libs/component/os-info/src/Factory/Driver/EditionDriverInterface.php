<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Provides the edition of an operating system.
 */
interface EditionDriverInterface
{
    /**
     * @return non-empty-string|null
     */
    public function tryGetEdition(FamilyInterface $family): ?string;
}
