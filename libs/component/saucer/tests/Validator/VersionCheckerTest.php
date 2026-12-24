<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Validator;

use Boson\Component\Saucer\Exception\Environment\UnsupportedVersionException;
use Boson\Component\Saucer\Validator\VersionChecker;
use Testo\Assert\ExpectNoAssertions;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class VersionCheckerTest
{
    #[ExpectNoAssertions]
    #[DataSet(['0.6.0'], 'minimal required')]
    #[DataSet(['0.6.1'], 'patch release')]
    #[DataSet(['0.6.99'], 'last patch release')]
    public function testSupportedVersionIsAccepted(string $version): void
    {
        VersionChecker::check($version);
    }

    #[DataSet(['0.5.99'], 'below the minimal required')]
    #[DataSet(['0.7.0'], 'first unsupported')]
    #[DataSet(['1.0.0'], 'next major')]
    #[DataSet([''], 'empty')]
    public function testUnsupportedVersionIsRejected(string $version): never
    {
        Expect::exception(UnsupportedVersionException::class)
            ->withMessageContaining('at least 0.6.0 (and lower than 0.7.0)');

        VersionChecker::check($version);
    }
}
