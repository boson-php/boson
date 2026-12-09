<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

/**
 * Identifiers of the window events accepted by `saucer_window_on()`
 * and `saucer_window_once()`.
 *
 * Each event expects its own callback signature, see the description of
 * the corresponding constant. The first argument of every callback is the
 * window pointer and the last one is the user data passed on subscription.
 *
 * Passing an identifier which is not declared here terminates the process.
 */
final readonly class WindowEvent
{
    /**
     * Called when the Window decorations change.
     *
     * ```
     * fn(CData $window, int $decoration, ?CData $data): void // WindowDecoration::SAUCER_WINDOW_DECORATION_*
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_DECORATED = 0;

    /**
     * Called when the Window is maximized or restored after being maximized.
     *
     * ```
     * fn(CData $window, bool $maximized, ?CData $data): void
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_MAXIMIZE = 1;

    /**
     * Called when the Window is minimized or restored after being minimized.
     *
     * ```
     * fn(CData $window, bool $minimized, ?CData $data): void
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_MINIMIZE = 2;

    /**
     * Called when the Window is closed.
     *
     * ```
     * fn(CData $window, ?CData $data): void
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_CLOSED = 3;

    /**
     * Called when the Window is resized.
     *
     * ```
     * fn(CData $window, int $width, int $height, ?CData $data): void
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_RESIZE = 4;

    /**
     * Called when the Window gains or loses focus.
     *
     * ```
     * fn(CData $window, bool $focused, ?CData $data): void
     * ```
     */
    public const int SAUCER_WINDOW_EVENT_FOCUS = 5;

    /**
     * Called when the Window is about to be closed.
     *
     * ```
     * fn(CData $window, ?CData $data): int // Policy::SAUCER_POLICY_*
     * ```
     *
     * Return {@see Policy::SAUCER_POLICY_BLOCK} to keep the Window open.
     */
    public const int SAUCER_WINDOW_EVENT_CLOSE = 6;

    private function __construct() {}
}
