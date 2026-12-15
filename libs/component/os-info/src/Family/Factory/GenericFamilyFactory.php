<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Creates the family from its name.
 */
final readonly class GenericFamilyFactory implements FamilyFactoryInterface
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        private string $name = \PHP_OS_FAMILY,
    ) {}

    public function createFamily(): FamilyInterface
    {
        return Family::of($this->name);
    }
}
