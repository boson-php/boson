<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family;

use Boson\Component\OsInfo\FamilyInterface;

final readonly class BuiltinFamily implements FamilyInterface
{
    use FamilyImpl;

    /**
     * @param non-empty-string $name
     *
     * @internal this is an internal library constructor, please do not use it in your code
     * @psalm-internal Boson\Component\OsInfo\Family
     */
    public function __construct(string $name, ?FamilyInterface $parent = null)
    {
        $this->name = $name;
        $this->parent = $parent;
    }
}
