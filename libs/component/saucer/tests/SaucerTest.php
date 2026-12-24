<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\Backend;
use Boson\Component\Saucer\Exception\InvalidLibraryException;
use Boson\Component\Saucer\Loader\LibraryLocator;
use Boson\Component\Saucer\Saucer;
use FFI\Exception as FFIException;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Expect;
use Testo\Test;

#[Test]
final class SaucerTest
{
    public function testMissingLibraryIsRejected(): never
    {
        Expect::exception(InvalidLibraryException::class)
            ->withMessageContaining('missing-library.so');

        new Saucer(__DIR__ . '/missing-library.so');
    }

    public function testMissingLibraryOfLocatorIsRejected(): never
    {
        $locator = new LibraryLocator(localDirectory: __DIR__ . '/missing-directory');

        Expect::exception(InvalidLibraryException::class)
            ->withMessageContaining('missing-directory');

        Saucer::createFromGlobals($locator);
    }

    /**
     * Every C function of the header is resolved while the library
     * is being loaded, so the load itself checks the header against
     * the bundled binary.
     */
    public function testBundledLibraryIsLoaded(): void
    {
        try {
            $saucer = Saucer::createFromGlobals();
        } catch (FFIException $e) {
            // A missing function is a defect of the package, while the library,
            // which cannot be loaded at all, lacks its system dependencies
            // (like WebKitGTK or Qt), which is a defect of the environment
            if (\str_starts_with($e->getMessage(), 'Failed resolving')) {
                throw $e;
            }

            throw new SkipTest($e->getMessage());
        }

        Assert::string($saucer->boson_version())
            ->matchesRegex('/^\d+\.\d+\.\d+/');
        Assert::notSame($saucer->boson_get_backend(), Backend::BOSON_BACKEND_UNKNOWN);
    }
}
