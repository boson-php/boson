<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

/**
 * Prints the query as the "application/x-www-form-urlencoded" data,
 * the same way a browser submits a form (a space is printed as "+").
 *
 * ```
 * $query = new Query(['q' => 'a+b c', 'debug' => null, 'tags' => ['x', 'y']]);
 *
 * echo new FormUrlEncodedQueryPrinter()->print($query); // "q=a%2Bb+c&debug&tags=x&tags=y"
 * ```
 *
 * Note: A parameter without a value is printed as a name only.
 *
 * @link https://url.spec.whatwg.org/#concept-urlencoded-serializer
 *
 * @api
 */
final readonly class FormUrlEncodedQueryPrinter extends RepeatedNameQueryPrinter
{
    /**
     * The characters of a parameter that are never percent-encoded: The
     * ones allowed by the "application/x-www-form-urlencoded" serializer
     * and the space, which is printed as "+".
     *
     * @var list<non-empty-string>
     */
    private const array PARAMETER = ['*', ' '];

    protected function printValue(string $nameOrValue): string
    {
        // The "~" is an unreserved character, but the form serializer encodes it
        return \strtr(self::encode($nameOrValue, self::PARAMETER), [
            ' ' => '+',
            '~' => '%7E',
        ]);
    }
}
