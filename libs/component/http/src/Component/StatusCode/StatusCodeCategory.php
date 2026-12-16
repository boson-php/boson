<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode;

use Boson\Component\Http\Component\StatusCode\Category\StatusCodeCategoryImpl;
use Boson\Component\Http\Exception\InvalidStatusCodeCategoryException;
use Boson\Contracts\Http\Component\StatusCode\StatusCodeCategoryInterface;

require_once __DIR__ . '/Category/constants.php';

/**
 * Implements enum-like structure representing predefined
 * status code categories.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class StatusCodeCategory implements StatusCodeCategoryInterface
{
    use StatusCodeCategoryImpl;

    /**
     * Creates the category with the given name and meaning.
     *
     * ```
     * new StatusCodeCategory('Custom');
     * new StatusCodeCategory('Failure', isError: true);
     * ```
     *
     * @throws InvalidStatusCodeCategoryException in case of the name is empty
     */
    public function __construct(string $name, ?bool $isError = null)
    {
        self::assertValidName($name);

        $this->name = $name;
        $this->isError = $isError;
    }

    /**
     * The request was received, continuing process (1xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.1xx
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface Informational = Category\INFORMATIONAL;

    /**
     * The request was successfully received, understood, and accepted (2xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.2xx
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface Successful = Category\SUCCESSFUL;

    /**
     * Further action needs to be taken in order to complete the request (3xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.3xx
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface Redirection = Category\REDIRECTION;

    /**
     * The request contains bad syntax or cannot be fulfilled (4xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.4xx
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface ClientError = Category\CLIENT_ERROR;

    /**
     * The server failed to fulfill an apparently valid request (5xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.5xx
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface ServerError = Category\SERVER_ERROR;

    /**
     * The code is outside the classes of the valid status codes and
     * is used for internal communication of a non-HTTP status, like
     * an error of a library (6xx-9xx).
     *
     * @link https://httpwg.org/specs/rfc9110.html#status.codes
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const StatusCodeCategoryInterface Internal = Category\INTERNAL;

    /**
     * @var non-empty-array<non-empty-string, StatusCodeCategoryInterface>
     */
    private const array CASES = [
        'Informational' => self::Informational,
        'Successful' => self::Successful,
        'Redirection' => self::Redirection,
        'Client Error' => self::ClientError,
        'Server Error' => self::ServerError,
        'Internal' => self::Internal,
    ];

    /**
     * Translates a string value into the corresponding
     * {@see StatusCodeCategory} case, if any. If there is no
     * matching case defined, it will return {@see null}.
     *
     * ```
     * StatusCodeCategory::tryFrom('Client Error'); // StatusCodeCategory::ClientError
     * ```
     *
     * @api
     */
    public static function tryFrom(string $value): ?StatusCodeCategoryInterface
    {
        return self::CASES[$value] ?? null;
    }

    /**
     * Translates a string value into the corresponding
     * {@see StatusCodeCategory} case, if any. If there is no
     * matching case defined, it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): StatusCodeCategoryInterface
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Return a packed {@see array} of all cases in an enumeration,
     * in order of declaration.
     *
     * @api
     *
     * @return non-empty-list<StatusCodeCategoryInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the name belongs to a predefined category.
     *
     * ```
     * StatusCodeCategory::isBuiltin('Successful'); // true
     * StatusCodeCategory::isBuiltin('Custom');     // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $category): bool
    {
        return self::tryFrom($category) !== null;
    }

    /**
     * Returns the category by its name. The same name is the same category.
     *
     * ```
     * assert(StatusCodeCategory::of('Successful') === StatusCodeCategory::Successful);
     * assert(StatusCodeCategory::of('Custom') === StatusCodeCategory::of('Custom'));
     * ```
     *
     * A non-standard category may be defined by the function:
     *
     * ```
     * $category = StatusCodeCategory::of('Custom', static fn(StatusCodeCategory $base) => new StatusCodeCategory(
     *     name: $base->name,
     *     isError: true,
     * ));
     * ```
     *
     * @api
     *
     * @param (\Closure(self): StatusCodeCategoryInterface)|null $otherwise
     *        defines the category which is neither predefined nor defined yet
     *
     * @throws InvalidStatusCodeCategoryException in case of the name is empty
     */
    public static function of(\Stringable|string $category, ?\Closure $otherwise = null): StatusCodeCategoryInterface
    {
        if ($category instanceof StatusCodeCategoryInterface) {
            return $category;
        }

        $name = (string) $category;
        $known = self::tryFrom($name);

        if ($known !== null) {
            return $known;
        }

        /** @var \WeakMap<StatusCodeCategoryInterface, true> $created */
        static $created = new \WeakMap();

        foreach ($created as $existing => $_) {
            if ($existing->name === $name) {
                return $existing;
            }
        }

        $created[$result = self::create(new self($name), $otherwise)] = true;

        return $result;
    }

    /**
     * @param (\Closure(self): StatusCodeCategoryInterface)|null $otherwise
     */
    private static function create(self $base, ?\Closure $otherwise): StatusCodeCategoryInterface
    {
        if ($otherwise === null) {
            return $base;
        }

        return $otherwise($base);
    }

    /**
     * Returns the category of the HTTP status code, or {@see null}
     * in case of the code is not a three-digit integer.
     *
     * ```
     * StatusCodeCategory::tryFromHttpStatusCode(404);  // StatusCodeCategory::ClientError
     * StatusCodeCategory::tryFromHttpStatusCode(600);  // StatusCodeCategory::Internal
     * StatusCodeCategory::tryFromHttpStatusCode(1000); // null
     * ```
     *
     * @api
     */
    public static function tryFromHttpStatusCode(int $code): ?StatusCodeCategoryInterface
    {
        return match (\intdiv($code, 100)) {
            1 => self::Informational,
            2 => self::Successful,
            3 => self::Redirection,
            4 => self::ClientError,
            5 => self::ServerError,
            6, 7, 8, 9 => self::Internal,
            default => null,
        };
    }

    /**
     * Returns the category of the HTTP status code. If the code
     * is not a three-digit integer, it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if the code is not a three-digit integer
     */
    public static function fromHttpStatusCode(int $code): StatusCodeCategoryInterface
    {
        return self::tryFromHttpStatusCode($code)
            ?? throw new \ValueError(\sprintf(
                '%d is not a valid HTTP status code for enum-like %s',
                $code,
                self::class,
            ));
    }
}
