<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers;

use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Component\Http\Internal\Validation\HeaderNameRule;
use Boson\Component\Http\Internal\Validation\HeaderValueRule;

/**
 * Validates and normalizes the header names and values.
 *
 * @link https://httpwg.org/specs/rfc9110.html#fields
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class HeaderNormalizer
{
    /**
     * Returns the lowercase name, or {@see null} in case
     * of the name is not a token.
     *
     * @return non-empty-lowercase-string|null
     */
    public static function tryNormalizeName(string|int $name): ?string
    {
        $name = (string) $name;

        if (!HeaderNameRule::isValid($name)) {
            return null;
        }

        return \strtolower($name);
    }

    /**
     * @return non-empty-lowercase-string
     * @throws InvalidHeaderNameException in case of the name is not a token
     */
    public static function normalizeName(string|int $name): string
    {
        $normalized = self::tryNormalizeName($name);

        if ($normalized !== null) {
            return $normalized;
        }

        if ($name === '') {
            throw InvalidHeaderNameException::becauseHeaderNameIsEmpty();
        }

        throw InvalidHeaderNameException::becauseHeaderNameIsInvalid((string) $name);
    }

    /**
     * The leading and trailing whitespaces are not part of the value.
     *
     * @param non-empty-lowercase-string $name
     *
     * @throws InvalidHeaderValueException in case of the value is not
     *         a string or contains the prohibited characters
     */
    public static function normalizeValue(string $name, mixed $value): string
    {
        if (\is_int($value)) {
            return (string) $value;
        }

        if (!\is_string($value)) {
            throw InvalidHeaderValueException::becauseHeaderValueIsNotString($name, $value);
        }

        if (!HeaderValueRule::isValid($value)) {
            throw InvalidHeaderValueException::becauseHeaderValueIsInvalid($name);
        }

        return \trim($value, " \t");
    }

    /**
     * @param non-empty-lowercase-string $name
     * @param mixed $values A value or a list of the values
     *
     * @return list<string>
     * @throws InvalidHeaderValueException in case of a value is invalid
     */
    public static function normalizeValues(string $name, mixed $values): array
    {
        if (!\is_iterable($values)) {
            return [self::normalizeValue($name, $values)];
        }

        $result = [];

        foreach ($values as $value) {
            $result[] = self::normalizeValue($name, $value);
        }

        return $result;
    }

    /**
     * The names differing only in case are the same header, so their
     * values are merged, the header without values is not defined.
     *
     * @param iterable<mixed, mixed> $headers
     *
     * @return array<int|non-empty-lowercase-string, non-empty-list<string>>
     * @throws InvalidHeadersException in case of the headers are a list
     *         of the values without the names
     * @throws InvalidHeaderNameException in case of a name is invalid
     * @throws InvalidHeaderValueException in case of a value is invalid
     */
    public static function normalizeLines(iterable $headers): array
    {
        // The sequential indexes are valid header names ("0", "1"), while
        // such an array is a list of the values passed instead of the map
        if (\is_array($headers) && $headers !== [] && \array_is_list($headers)) {
            throw InvalidHeadersException::becauseHeadersAreList();
        }

        $result = [];

        foreach ($headers as $name => $values) {
            if (!\is_string($name) && !\is_int($name)) {
                throw InvalidHeaderNameException::becauseHeaderNameIsNotString($name);
            }

            $normalized = self::normalizeName($name);

            foreach (self::normalizeValues($normalized, $values) as $value) {
                $result[$normalized][] = $value;
            }
        }

        return $result;
    }
}
