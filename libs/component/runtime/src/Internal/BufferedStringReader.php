<?php

declare(strict_types=1);

namespace Boson\Internal;

use Boson\Component\Saucer\SaucerInterface;
use FFI\CData;

/**
 * Reads the strings, which the library writes into a buffer
 * allocated by the caller.
 *
 * ```
 * $title = $reader->read(static function (?CData $buffer, CData $size) use ($api, $window): void {
 *     $api->saucer_window_title($window, $buffer, $size);
 * });
 * ```
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson
 */
final readonly class BufferedStringReader
{
    public function __construct(
        private SaucerInterface $api,
    ) {}

    /**
     * @param \Closure(CData|null, CData): void $getter Receives the buffer
     *        and the pointer to its size. The buffer is {@see null} while
     *        only the size of the string is requested.
     */
    public function read(\Closure $getter): string
    {
        $size = $this->api->new('size_t');

        $getter(null, \FFI::addr($size));

        /** @var int $length */
        $length = $size->cdata;

        if ($length <= 0) {
            return '';
        }

        $buffer = $this->api->new('char[' . $length . ']');

        $getter($buffer, \FFI::addr($size));

        /** @var int<0, max> $length */
        $length = $size->cdata;

        return \FFI::string($buffer, $length);
    }

    /**
     * Returns the string representation of the `saucer_url*` struct.
     */
    public function readUrl(CData $url): string
    {
        return $this->read(function (?CData $buffer, CData $size) use ($url): void {
            $this->api->saucer_url_string($url, $buffer, $size);
        });
    }
}
