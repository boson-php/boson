<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of a CPU instruction set.
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface InstructionSetInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets the name of the instruction set.
     *
     * @var non-empty-string
     */
    public string $name {
        get;
    }
}
