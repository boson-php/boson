<?php

declare(strict_types=1);

use Boson\Component\Container\LayeredContainerBuilder;

[, $autoload, $directory] = $argv;

require $autoload;

// The configuration does not exist, so the compilation is not possible
$factory = new LayeredContainerBuilder(['unknown.yaml'])->build($directory);

echo \json_encode([
    'service' => $factory->create('window')->get('service')::class,
    'files' => \str_replace('\\', '/', \get_included_files()),
], \JSON_THROW_ON_ERROR);
