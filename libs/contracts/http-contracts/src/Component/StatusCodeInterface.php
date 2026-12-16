<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component;

use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;
use Boson\Contracts\ValueObject\IntValueObjectInterface;

/**
 * Representation of a status code of an HTTP response.
 *
 * Two status codes are equal in case of their {@see $code} values are
 * equal: The {@see $reason} does NOT participate in the comparison.
 *
 * The range of the {@see $code} is defined by the implementation and can
 * be specified using the `T` template, for example the three-digit codes:
 *
 * ```
 * StatusCodeInterface<int<100, 999>>
 * ```
 *
 * @link https://httpwg.org/specs/rfc9110.html#status.codes
 *
 * @template-covariant T of int = int
 *
 * @template-extends IntValueObjectInterface<T>
 */
interface StatusCodeInterface extends IntValueObjectInterface, \Stringable
{
    /**
     * Gets an integer value of the status code (e.g., `200`, `404`).
     *
     * The value is ALWAYS the same as the result
     * of the {@see toInteger()} method.
     *
     * @var T
     */
    public int $code { get; }

    /**
     * Gets a reason phrase of the status code (e.g., `OK`, `Not Found`).
     *
     * Property contains {@see null} in case of the reason phrase is not
     * known, while an empty string is an empty reason phrase.
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     */
    public ?string $reason { get; }

    /**
     * Gets a category of the status code.
     *
     * Property contains {@see null} in case of the category
     * of the status code is not known.
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     */
    public ?StatusCodeCategoryInterface $category { get; }

    /**
     * Returns a string representation of a status code
     *
     * @return non-empty-string
     */
    public function __toString(): string;
}
