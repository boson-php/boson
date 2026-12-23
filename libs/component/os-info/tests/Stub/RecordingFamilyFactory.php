<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Stub;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Factory that always returns the given family and counts
 * how many times the family was requested.
 */
final class RecordingFamilyFactory implements FamilyFactoryInterface
{
    /**
     * The number of {@see createFamily()} calls.
     *
     * @var int<0, max>
     */
    public private(set) int $calls = 0;

    public function __construct(
        private readonly FamilyInterface $family = new Family('recording'),
    ) {}

    #[\Override]
    public function createFamily(): FamilyInterface
    {
        ++$this->calls;

        return $this->family;
    }
}
