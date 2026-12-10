<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Validator;

use Boson\Component\Saucer\Exception\Environment\UnsupportedVersionException;

final readonly class VersionChecker
{
    /**
     * @var non-empty-string
     */
    private const string MINIMAL_REQUIRED_VERSION = '0.6.0';

    /**
     * @var non-empty-string
     */
    private const string MAXIMAL_SUPPORTED_VERSION = '0.7.0';

    /**
     * @throws UnsupportedVersionException in case of the library does not
     *         provide its version or the version is not supported
     */
    public static function check(\FFI $saucer): void
    {
        try {
            /** @phpstan-ignore-next-line : Method may not be found */
            $version = $saucer->boson_version();
        } catch (\Throwable $e) {
            throw UnsupportedVersionException::becauseVersionIsInvalid(
                version: 'unknown',
                min: self::MINIMAL_REQUIRED_VERSION,
                max: self::MAXIMAL_SUPPORTED_VERSION,
                previous: $e,
            );
        }

        if (!\is_string($version)) {
            throw UnsupportedVersionException::becauseVersionIsInvalid(
                version: 'unknown',
                min: self::MINIMAL_REQUIRED_VERSION,
                max: self::MAXIMAL_SUPPORTED_VERSION,
            );
        }

        $isSupported = \version_compare($version, self::MINIMAL_REQUIRED_VERSION, '>=')
            && \version_compare($version, self::MAXIMAL_SUPPORTED_VERSION, '<');

        if ($isSupported) {
            return;
        }

        throw UnsupportedVersionException::becauseVersionIsInvalid(
            version: $version,
            min: self::MINIMAL_REQUIRED_VERSION,
            max: self::MAXIMAL_SUPPORTED_VERSION,
        );
    }
}
