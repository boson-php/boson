<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

/**
 * Identifiers of the application events accepted by `saucer_application_on()`
 * and `saucer_application_once()`.
 *
 * Passing an identifier which is not declared here terminates the process.
 */
final readonly class ApplicationEvent
{
    /**
     * Called when the application is about to quit.
     *
     * ```
     * fn(CData $app, ?CData $data): int // Policy::SAUCER_POLICY_*
     * ```
     *
     * Return {@see Policy::SAUCER_POLICY_BLOCK} to prevent quitting.
     */
    public const int SAUCER_APPLICATION_EVENT_QUIT = 0;

    private function __construct() {}
}
