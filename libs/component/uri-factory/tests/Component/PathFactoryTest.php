<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Factory\Tests\Component;

use Boson\Component\Uri\Component\Path;
use Boson\Component\Uri\Component\Path\PathPrinterInterface;
use Boson\Component\Uri\Factory\Component\Path\Rfc3986PathFactory;
use Boson\Contracts\Uri\Component\PathInterface;
use Boson\Contracts\Uri\Factory\Exception\InvalidUriComponentExceptionInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

#[Test]
final class PathFactoryTest
{
    #[DataSet(['', false, []], 'empty')]
    #[DataSet(['/', true, ['']], 'root')]
    #[DataSet(['/a/b', true, ['a', 'b']], 'absolute')]
    #[DataSet(['/a/b/', true, ['a', 'b', '']], 'trailing slash')]
    #[DataSet(['/a//b', true, ['a', '', 'b']], 'empty segment is kept')]
    #[DataSet(['//a', true, ['', 'a']], 'leading double slash')]
    #[DataSet(['a/b', false, ['a', 'b']], 'rootless')]
    #[DataSet(['/a%2Fb/c%20d', true, ['a/b', 'c d']], 'encoded slash stays inside segment')]
    #[DataSet(['/a+b', true, ['a+b']], 'plus is not a space')]
    #[DataSet(['/100%zz', true, ['100%zz']], 'invalid percent-encoding is kept')]
    public function testRfc3986PathFactory(string $path, bool $isAbsolute, array $segments): void
    {
        $result = new Rfc3986PathFactory()->createPathFromString($path);

        Assert::same($result->isAbsolute, $isAbsolute);
        Assert::same(\iterator_to_array($result), $segments);
    }

    #[DataSet([['a/b', 'c d', '', 'x:y@z+'], true], 'absolute')]
    #[DataSet([['a:b', 'c'], false], 'rootless')]
    public function testRfc3986PathFactoryRoundTrip(array $segments, bool $isAbsolute): void
    {
        $path = new Path($segments, $isAbsolute);

        Assert::true(new Rfc3986PathFactory()->createPathFromString($path)->equals($path));
    }

    public function testPrinterIsUsed(): void
    {
        $printer = new class implements PathPrinterInterface {
            public function print(PathInterface $path): string
            {
                return \implode(' > ', \iterator_to_array($path, false));
            }
        };

        Assert::same(new Rfc3986PathFactory($printer)->createPathFromString('/a/b')->toString(), 'a > b');
    }

    #[DataSet(['/a?b', '?'], 'query delimiter')]
    #[DataSet(['/a#b', '#'], 'fragment delimiter')]
    public function testPathWithDelimiterThrows(string $path, string $delimiter): never
    {
        Expect::exception(InvalidUriComponentExceptionInterface::class)
            ->withMessageContaining(\sprintf('"%s"', $delimiter));

        new Rfc3986PathFactory()->createPathFromString($path);
    }
}
