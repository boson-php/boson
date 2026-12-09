<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Validator;

use Boson\Component\Saucer\Exception\Environment\UnsupportedVersionException;
use Boson\Component\Saucer\Validator\VersionChecker;
use Testo\Expect;
use Testo\Test;

#[Test]
final class VersionCheckerTest
{
    public function testLibraryWithoutVersionIsRejected(): never
    {
        // The library without any definitions does not provide the version
        $library = \FFI::cdef();

        Expect::exception(UnsupportedVersionException::class)
            ->withMessageContaining('unknown');

        VersionChecker::check($library);
    }
}
