<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component\StatusCode;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * Representation of a category (class) of a status code, which describes
 * the kind of the result regardless of the specific status code.
 *
 * Two categories are equal in case of their {@see $name} values are equal.
 *
 * @link https://httpwg.org/specs/rfc9110.html#status.codes
 *
 * @template-extends StringValueObjectInterface<non-empty-string>
 */
interface StatusCodeCategoryInterface extends StringValueObjectInterface, \Stringable
{
    /**
     * Gets a name of the category (e.g., `Successful`, `Client Error`).
     *
     * The value is ALWAYS the same as the result
     * of the {@see toString()} method.
     *
     * @var non-empty-string
     */
    public string $name { get; }

    /**
     * A category is an error one if a status code of this category
     * means that the request was not fulfilled.
     *
     * Property contains {@see null} in case of the meaning
     * of the category is not known.
     */
    public ?bool $isError { get; }

    /**
     * Returns string representation of the category.
     *
     * @return non-empty-string
     */
    public function __toString(): string;
}
