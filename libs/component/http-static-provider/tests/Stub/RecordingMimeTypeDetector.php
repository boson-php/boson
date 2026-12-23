<?php

declare(strict_types=1);

namespace Boson\Component\Http\Static\Tests\Stub;

use Boson\Component\Http\Static\Mime\MimeTypeDetectorInterface;

/**
 * Mime type detector that returns a predefined mime type and
 * remembers every pathname it was asked about.
 */
final class RecordingMimeTypeDetector implements MimeTypeDetectorInterface
{
    /**
     * The pathnames passed to {@see findMimeTypeByFile()}, in the order of calls.
     *
     * @var list<non-empty-string>
     */
    public private(set) array $pathnames = [];

    public function __construct(
        /**
         * The mime type returned for every pathname.
         *
         * @var non-empty-lowercase-string|null
         */
        private readonly ?string $mimeType = null,
    ) {}

    public function findMimeTypeByFile(string $pathname): ?string
    {
        $this->pathnames[] = $pathname;

        return $this->mimeType;
    }
}
