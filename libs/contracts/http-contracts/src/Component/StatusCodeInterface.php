<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Component;

use Boson\Contracts\ValueObject\IntValueObjectInterface;

/**
 * Representation of a status code of an HTTP response.
 *
 * Two status codes are equal in case of their {@see $code} values are
 * equal: The {@see $reason} does NOT participate in the comparison.
 *
 * @link https://httpwg.org/specs/rfc9110.html#status.codes
 *
 * @template-extends IntValueObjectInterface<int<100, 999>>
 */
interface StatusCodeInterface extends IntValueObjectInterface, \Stringable
{
    /**
     * Gets an integer value of the status code (e.g., `200`, `404`).
     *
     * The value is ALWAYS the same as the result
     * of the {@see toInteger()} method.
     *
     * @var int<100, 999>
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
     * Returns a string representation of a status code
     *
     * @return non-empty-string
     */
    public function __toString(): string;
}
