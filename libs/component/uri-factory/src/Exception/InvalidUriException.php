<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Exception;

use Boson\Contracts\Uri\Factory\Exception\InvalidUriExceptionInterface;
use Uri\WhatWg\UrlValidationError;

/**
 * Occurs in case of the URI (or the URL) cannot be created from the
 * passed string.
 *
 * Note: The message does NOT contain the passed string, since it may
 *       contain credentials (e.g. "https://user:password@example.com"),
 *       while the messages are usually written to the logs.
 */
final class InvalidUriException extends \InvalidArgumentException implements
    InvalidUriExceptionInterface
{
    public static function becauseUriIsInvalid(): self
    {
        return new self('The URI is not a valid URI reference');
    }

    /**
     * @param list<UrlValidationError> $errors
     */
    public static function becauseUrlIsInvalid(array $errors = []): self
    {
        return new self('The URL is not valid' . self::formatErrors($errors));
    }

    public static function becauseUrlIsRelative(): self
    {
        return new self('The URL cannot be relative, a base URL is required to resolve it');
    }

    /**
     * @param list<UrlValidationError> $errors
     */
    public static function becauseBaseUrlIsInvalid(array $errors = []): self
    {
        return new self('The base URL is not a valid absolute URL' . self::formatErrors($errors));
    }

    public static function becauseComponentsAreUnsupported(\Throwable $previous): self
    {
        return new self('The URI components are not supported by the implementation', previous: $previous);
    }

    /**
     * Formats the types of the errors which cause the failure, without
     * the context, since it contains a part of the passed string.
     *
     * @param list<UrlValidationError> $errors
     */
    private static function formatErrors(array $errors): string
    {
        $types = [];

        foreach ($errors as $error) {
            if ($error->failure) {
                $types[] = $error->type->name;
            }
        }

        if ($types === []) {
            return '';
        }

        return ' (' . \implode(', ', $types) . ')';
    }
}
