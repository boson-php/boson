<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode\Category;

use Boson\Component\Http\Exception\InvalidStatusCodeCategoryException;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;

/**
 * @phpstan-require-implements StatusCodeCategoryInterface
 *
 * @internal this is an internal library trait, please do not use it in your code
 * @psalm-internal Boson\Component\Http\Component
 */
trait StatusCodeCategoryImpl
{
    /**
     * @var non-empty-string
     */
    public readonly string $name;

    public readonly ?bool $isError;

    /**
     * @phpstan-assert non-empty-string $name
     *
     * @throws InvalidStatusCodeCategoryException in case of the name is empty
     */
    private static function assertValidName(string $name): void
    {
        if ($name !== '') {
            return;
        }

        throw InvalidStatusCodeCategoryException::becauseCategoryNameIsEmpty();
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof StatusCodeCategoryInterface
                && $other->name === $this->name);
    }

    public function toString(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
