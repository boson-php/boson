<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface ArchitectureInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * @var non-empty-string
     */
    public string $name {
        get;
    }

    public ?self $parent {
        get;
    }

    /**
     * Checks whether the architecture is the same as
     * or a descendant of the given one.
     */
    public function is(ArchitectureInterface $arch): bool;
}
