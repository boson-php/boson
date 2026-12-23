<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;
use Testo\ErrorHandler\ErrorHandlerPlugin;

return new ApplicationConfig(
    src: [__DIR__ . '/src'],
    suites: [
        new SuiteConfig(
            name: 'http-body-decoder',
            location: [__DIR__ . '/tests'],
            plugins: [
                new ErrorHandlerPlugin(failOnError: true),
            ],
        ),
    ],
);
