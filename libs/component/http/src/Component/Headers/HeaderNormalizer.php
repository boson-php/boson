<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Headers;

use Boson\Component\Http\Exception\InvalidHeaderNameException;
use Boson\Component\Http\Exception\InvalidHeadersException;
use Boson\Component\Http\Exception\InvalidHeaderValueException;
use Boson\Component\Http\Internal\Validation\HeaderNameRule;
use Boson\Component\Http\Internal\Validation\HeaderValueRule;

/**
 * @link https://httpwg.org/specs/rfc9110.html#fields
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\Http
 */
final readonly class HeaderNormalizer
{
    /**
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
    public static function normalizeNameOrFail(string|int $name): string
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
     * @param non-empty-lowercase-string $name
     *
     * @throws InvalidHeaderValueException in case of the value is not
     *         a string or contains the prohibited characters
     */
    public static function normalizeValueOrFail(string $name, mixed $value): string|\Stringable
    {
        if (\is_int($value)) {
            return (string) $value;
        }

        if (!\is_string($value) && !$value instanceof \Stringable) {
            throw InvalidHeaderValueException::becauseHeaderValueIsNotString($name, $value);
        }

        if (!HeaderValueRule::isValid((string) $value)) {
            throw InvalidHeaderValueException::becauseHeaderValueIsInvalid($name);
        }

        if ($value instanceof \Stringable) {
            return $value;
        }

        return \trim($value, " \t");
    }

    /**
     * @param non-empty-lowercase-string $name
     * @param mixed $values A value or a list of the values
     *
     * @return list<string|\Stringable>
     * @throws InvalidHeaderValueException in case of a value is invalid
     */
    public static function normalizeValuesOrFail(string $name, mixed $values): array
    {
        // An object with a string representation is a value,
        // even in case of it is a sequence of something too
        if ($values instanceof \Stringable || !\is_iterable($values)) {
            return [self::normalizeValueOrFail($name, $values)];
        }

        $result = [];

        foreach ($values as $value) {
            $result[] = self::normalizeValueOrFail($name, $value);
        }

        return $result;
    }

    /**
     * The names differing only in case are the same header, so their
     * values are merged, the header without values is not defined.
     *
     * @param iterable<mixed, mixed> $headers
     *
     * @return array<int|non-empty-lowercase-string, non-empty-list<string|\Stringable>>
     * @throws InvalidHeadersException in case of the headers are a list
     *         of the values without the names
     * @throws InvalidHeaderNameException in case of a name is invalid
     * @throws InvalidHeaderValueException in case of a value is invalid
     */
    public static function normalizeLinesOrFail(iterable $headers): array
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

            $normalized = self::normalizeNameOrFail($name);

            foreach (self::normalizeValuesOrFail($normalized, $values) as $value) {
                $result[$normalized][] = $value;
            }
        }

        return $result;
    }
}
