<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Stub;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\RegistryInterface;

final readonly class InMemoryRegistry implements RegistryInterface
{
    public function __construct(
        /**
         * @var array<non-empty-string, string|int<0, max>>
         */
        private array $values = [],
    ) {}

    public function readString(string $name): string
    {
        $value = $this->values[$name] ?? '';

        if (!\is_string($value)) {
            return '';
        }

        return $value;
    }

    public function readDword(string $name): int
    {
        $value = $this->values[$name] ?? 0;

        if (!\is_int($value)) {
            return 0;
        }

        return $value;
    }
}
