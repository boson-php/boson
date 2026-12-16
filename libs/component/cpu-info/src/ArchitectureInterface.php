<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of a CPU architecture.
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface ArchitectureInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets the name of the architecture.
     *
     * @var non-empty-string
     */
    public string $name {
        get;
    }

    /**
     * Gets the parent architecture, or {@see null}
     * in case of the architecture has no parent.
     */
    public ?self $parent {
        get;
    }

    /**
     * Checks whether the architecture is the same as
     * or a descendant of the given one.
     */
    public function is(ArchitectureInterface $arch): bool;
}
