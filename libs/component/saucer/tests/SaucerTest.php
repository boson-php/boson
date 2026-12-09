<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests;

use Boson\Component\Saucer\Exception\InvalidLibraryException;
use Boson\Component\Saucer\Loader\LibraryDetector;
use Boson\Component\Saucer\Saucer;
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

    public function testMissingLibraryOfDetectorIsRejected(): never
    {
        $detector = new LibraryDetector()
            ->withLocalDirectory(__DIR__ . '/missing-directory');

        Expect::exception(InvalidLibraryException::class)
            ->withMessageContaining('missing-directory');

        Saucer::createWithLibraryDetector($detector);
    }
}
