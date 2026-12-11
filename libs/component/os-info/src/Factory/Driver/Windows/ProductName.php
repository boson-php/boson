<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver\Windows;

/**
 * Splits the Windows product name (like "Windows 11 Pro") into
 * the name ("Windows 11") and the edition ("Pro").
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\OsInfo\Factory\Driver
 */
final readonly class ProductName
{
    /**
     * Matches the "Windows 11", "Windows 8.1", "Windows Server 2008 R2",
     * "Windows Vista" and the rest of the product name as the edition.
     *
     * @var non-empty-string
     */
    private const string PATTERN = '/^(Windows(?:\h+Server)?\h+(?:\d+(?:\.\d+)?(?:\h+R2)?|Vista|XP))(?:\h+(.+))?$/i';

    private function __construct(
        /**
         * @var non-empty-string
         */
        public string $name,
        /**
         * @var non-empty-string|null
         */
        public ?string $edition,
    ) {}

    /**
     * The unknown format is returned as the name without the edition.
     */
    public static function tryParse(string $product): ?self
    {
        $product = \trim($product);

        if ($product === '') {
            return null;
        }

        if (\preg_match(self::PATTERN, $product, $matches) !== 1) {
            return new self($product, null);
        }

        $edition = \trim($matches[2] ?? '');

        if ($edition === '') {
            return new self($matches[1], null);
        }

        return new self($matches[1], $edition);
    }
}
