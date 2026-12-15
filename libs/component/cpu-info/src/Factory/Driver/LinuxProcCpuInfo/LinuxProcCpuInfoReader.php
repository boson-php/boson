<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfo;

/**
 * @phpstan-type ThreadInfoType array<non-empty-string, string>
 * @phpstan-type CoreInfoType array<int, ThreadInfoType>
 * @phpstan-type ProcessorInfoType iterable<int, CoreInfoType>
 *
 * @template-implements \IteratorAggregate<int, ProcessorInfoType>
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class LinuxProcCpuInfoReader implements \IteratorAggregate
{
    public function __construct(
        /**
         * @var non-empty-string
         */
        private string $pathname,
    ) {}

    /**
     * @return \Generator<int, ProcessorInfoType>
     */
    public function getIterator(): \Generator
    {
        $result = [];

        foreach ($this->readSegments() as $segment) {
            // Skips the system-wide segments (like the "Hardware"
            // and "Serial" of the ARM boards)
            if (!isset($segment['processor'])) {
                continue;
            }

            // Some CPUs (like ARM) do not provide the topology, so each
            // logical processor is treated as a separate core of
            // the single physical processor.
            $physical = (int) ($segment['physical id'] ?? 0);
            $core = (int) ($segment['core id'] ?? $segment['processor']);

            $result[$physical][$core][] = $segment;
        }

        yield from $result;
    }

    /**
     * @return iterable<array-key, ThreadInfoType>
     */
    private function readSegments(): iterable
    {
        $current = [];

        foreach ($this->readLines() as $line) {
            $offset = \strpos($line, ':');

            if ($offset === false) {
                if ($current !== []) {
                    yield $current;
                    $current = [];
                }

                continue;
            }

            $key = \trim(\substr($line, 0, $offset));

            if ($key === '') {
                continue;
            }

            $value = \trim(\substr($line, $offset + 1));

            $current[$key] = $value;
        }

        if ($current !== []) {
            yield $current;
        }
    }

    /**
     * @return iterable<array-key, string>
     */
    private function readLines(): iterable
    {
        // The "open_basedir" restriction emits the warning, while
        // the file is optional (like on any OS except Linux)
        $proc = @\fopen($this->pathname, 'rb');

        if ($proc === false) {
            return [];
        }

        while (!\feof($proc)) {
            yield (string) \fgets($proc);
        }

        \fclose($proc);
    }
}
