<?php

declare(strict_types=1);

namespace Boson\Tests\Unit\Internal;

use Boson\Component\Saucer\SaucerTestingStub;
use Boson\Internal\BufferedStringReader;
use FFI\CData;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class BufferedStringReaderTest
{
    private function createReader(): BufferedStringReader
    {
        $saucer = new SaucerTestingStub();
        $saucer->addDefaultMethod('new', static fn(string $type): CData => \FFI::cdef()->new($type));

        return new BufferedStringReader($saucer);
    }

    #[DataSet(['hello'], 'ascii')]
    #[DataSet(['Привет, мир'], 'multibyte')]
    #[DataSet(["first\0second"], 'nul delimited list')]
    public function testStringIsReadBySize(string $expected): void
    {
        $buffers = [];

        $actual = $this->createReader()
            ->read(static function (?CData $buffer, CData $size) use ($expected, &$buffers): void {
                $buffers[] = $buffer;
                $size[0] = \strlen($expected);

                if ($buffer !== null) {
                    \FFI::memcpy($buffer, $expected, \strlen($expected));
                }
            });

        Assert::same($actual, $expected);
        Assert::count($buffers, 2);
        Assert::null($buffers[0]);
        Assert::instanceOf($buffers[1], CData::class);
    }

    public function testEmptyStringIsReadByOneCall(): void
    {
        $calls = 0;

        $actual = $this->createReader()
            ->read(static function (?CData $buffer, CData $size) use (&$calls): void {
                ++$calls;
            });

        Assert::same($actual, '');
        Assert::same($calls, 1);
    }
}
