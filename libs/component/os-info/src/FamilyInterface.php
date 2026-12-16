<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface FamilyInterface extends StringValueObjectInterface, \Stringable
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
     * Checks whether the family is the given one or its descendant.
     */
    public function is(FamilyInterface $family): bool;
}
