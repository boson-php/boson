<?php

/**
 * Reads the cpuinfo file outside the "open_basedir", any
 * warning fails the process like the strict error handlers.
 *
 * Usage: php -d open_basedir=<root> open-basedir.php <autoload> <cpuinfo>
 */

declare(strict_types=1);

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfoDriver;

[, $autoload, $pathname] = $argv;

require $autoload;

\set_error_handler(static function (int $level, string $message): bool {
    // The silenced (@) errors are skipped, like the frameworks do
    if ((\error_reporting() & $level) === 0) {
        return true;
    }

    \fwrite(\STDERR, $message);

    exit(1);
});

$driver = new LinuxProcCpuInfoDriver($pathname);

echo \json_encode([
    $driver->tryGetVendor(Architecture::Amd64),
    $driver->tryGetName(Architecture::Amd64),
    $driver->tryGetCores(Architecture::Amd64),
    $driver->tryGetThreads(Architecture::Amd64),
    $driver->tryGetInstructionSets(Architecture::Amd64),
]);
