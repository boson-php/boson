<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\FinderConfig;

$sources = [];
$suites = [];

// Each package owns its suite, so a new package
// requires no registration in the monorepo
foreach (\glob(__DIR__ . '/libs/*/*/testo.php') as $pathname) {
    /** @var ApplicationConfig $package */
    $package = require $pathname;

    $sources = [...$sources, ...$package->src->includes];
    $suites = [...$suites, ...$package->suites];
}

return new ApplicationConfig(
    src: new FinderConfig(include: $sources),
    suites: $suites,
);
