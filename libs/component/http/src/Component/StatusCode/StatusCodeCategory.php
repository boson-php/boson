<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode;

/**
 * The class of the HTTP status code, defined by its first digit.
 *
 * @link https://httpwg.org/specs/rfc9110.html#overview.of.status.codes
 */
enum StatusCodeCategory: string
{
    /**
     * The request was received, continuing process (1xx).
     */
    case Informational = 'Informational';

    /**
     * The request was successfully received, understood, and accepted (2xx).
     */
    case Successful = 'Successful';

    /**
     * Further action needs to be taken in order to complete the request (3xx).
     */
    case Redirection = 'Redirection';

    /**
     * The request contains bad syntax or cannot be fulfilled (4xx).
     */
    case ClientError = 'Client Error';

    /**
     * The server failed to fulfill an apparently valid request (5xx).
     */
    case ServerError = 'Server Error';

    /**
     * Checks whether the category is an error one (4xx or 5xx).
     *
     * ```
     * StatusCodeCategory::ClientError->isError(); // true
     * StatusCodeCategory::Redirection->isError(); // false
     * ```
     *
     * @api
     */
    public function isError(): bool
    {
        return $this === self::ClientError
            || $this === self::ServerError;
    }

    /**
     * Returns the category of the status code, or {@see null} in case of
     * the code is outside the classes defined by the RFC 9110 (6xx-9xx).
     *
     * @api
     */
    public static function tryFromHttpStatusCode(int $code): ?self
    {
        return match (\intdiv($code, 100)) {
            1 => self::Informational,
            2 => self::Successful,
            3 => self::Redirection,
            4 => self::ClientError,
            5 => self::ServerError,
            default => null,
        };
    }
}
