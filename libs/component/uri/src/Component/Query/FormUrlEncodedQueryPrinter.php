<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Component\Query;

/**
 * Prints the query as the "application/x-www-form-urlencoded" data, the
 * same way the browser submits a form and the {@see \URLSearchParams}
 * serializes it: A space is printed as "+", and all the characters except
 * the letters, digits, "*", "-", "." and "_" are percent-encoded.
 *
 * ```
 * $query = new Query(['q' => 'a+b c', 'debug' => null, 'tags' => ['x', 'y']]);
 *
 * echo new FormUrlEncodedQueryPrinter()->print($query); // "q=a%2Bb+c&debug&tags=x&tags=y"
 * ```
 *
 * Note: Unlike the URLSearchParams, a parameter without a value is
 *       printed as a name only.
 *
 * @link https://url.spec.whatwg.org/#concept-urlencoded-serializer
 *
 * @api
 */
final readonly class FormUrlEncodedQueryPrinter extends RepeatedNameQueryPrinter
{
    /**
     * The characters allowed by the "application/x-www-form-urlencoded"
     * serializer, which are encoded by the {@see \rawurlencode()}, and the
     * space, which is printed as "+".
     *
     * @var list<non-empty-string>
     */
    private const array PARAMETER = ['*', ' '];

    protected function printValue(string $nameOrValue): string
    {
        // The literal "+" is encoded, so a space is printed as "+", while
        // the "~" is kept by the rawurlencode(), but encoded by the form
        // serializer (a "~" of the result is ALWAYS the literal one)
        return \strtr(self::encode($nameOrValue, self::PARAMETER), [
            ' ' => '+',
            '~' => '%7E',
        ]);
    }
}
