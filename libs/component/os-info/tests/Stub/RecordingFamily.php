<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Stub;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Family that gives the same answer to every membership check
 * and records the families it was checked against.
 */
final class RecordingFamily implements FamilyInterface
{
    /**
     * The families passed to {@see is()}, in order of the calls.
     *
     * @var list<FamilyInterface>
     */
    public private(set) array $checked = [];

    public function __construct(
        /**
         * The answer given to every membership check.
         */
        private readonly bool $answer = false,
        /**
         * @var non-empty-string
         */
        public readonly string $name = 'recording',
        public readonly ?FamilyInterface $parent = null,
    ) {}

    #[\Override]
    public function is(FamilyInterface $family): bool
    {
        $this->checked[] = $family;

        return $this->answer;
    }

    /**
     * Returns {@see true} if no membership check was made against
     * a family other than the given one.
     */
    public function hasCheckedOnly(FamilyInterface $family): bool
    {
        return \array_all(
            $this->checked,
            static fn(FamilyInterface $checked): bool => $checked === $family,
        );
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other === $this;
    }

    #[\Override]
    public function toString(): string
    {
        return $this->name;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name;
    }
}
