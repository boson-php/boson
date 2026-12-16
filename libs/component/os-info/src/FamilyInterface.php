<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of an operating system family.
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface FamilyInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets the name of the family.
     *
     * @var non-empty-string
     */
    public string $name {
        get;
    }

    /**
     * Gets the parent family, or {@see null} in case of a root family.
     */
    public ?self $parent {
        get;
    }

    /**
     * Checks whether the family is the given one or its descendant.
     */
    public function is(FamilyInterface $family): bool;
}
