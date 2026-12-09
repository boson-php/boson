<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

/**
 * Identifiers of the webview events accepted by `saucer_webview_on()`
 * and `saucer_webview_once()`.
 *
 * Each event expects its own callback signature, see the description of
 * the corresponding constant. The first argument of every callback is the
 * webview pointer and the last one is the user data passed on subscription.
 *
 * Pointer arguments (url, icon, navigation, permission request) and string
 * arguments are valid only until the callback returns. Keep a copy instead
 * of the received pointer if the value is needed afterwards.
 *
 * Passing an identifier which is not declared here terminates the process.
 */
final readonly class WebViewEvent
{
    /**
     * Emitted when a web-page requests a permission.
     *
     * ```
     * fn(CData $webview, CData $request, ?CData $data): int // Status::SAUCER_STATE_*
     * ```
     *
     * The request is valid only during the callback. Use
     * `saucer_permission_request_copy()` to keep it, each copy is
     * reference counted and must be released with
     * `saucer_permission_request_free()`.
     *
     * A request which is never accepted is denied.
     */
    public const int SAUCER_WEBVIEW_EVENT_PERMISSION = 0;

    /**
     * Emitted when a web-page tries to go into fullscreen.
     *
     * ```
     * fn(CData $webview, bool $fullscreen, ?CData $data): int // Policy::SAUCER_POLICY_*
     * ```
     *
     * Return {@see Policy::SAUCER_POLICY_BLOCK} to prevent the change.
     */
    public const int SAUCER_WEBVIEW_EVENT_FULLSCREEN = 1;

    /**
     * Called when the DOM Content loaded.
     *
     * ```
     * fn(CData $webview, ?CData $data): void
     * ```
     */
    public const int SAUCER_WEBVIEW_EVENT_DOM_READY = 2;

    /**
     * Called when a new URL was loaded.
     *
     * ```
     * fn(CData $webview, CData $url, ?CData $data): void
     * ```
     *
     * The URL is valid only during the callback, use `saucer_url_copy()`
     * to keep it.
     */
    public const int SAUCER_WEBVIEW_EVENT_NAVIGATED = 3;

    /**
     * Called when the URL is about to change.
     *
     * ```
     * fn(CData $webview, CData $navigation, ?CData $data): int // Policy::SAUCER_POLICY_*
     * ```
     *
     * Return {@see Policy::SAUCER_POLICY_BLOCK} to cancel the navigation.
     *
     * The navigation is valid only during the callback and cannot be copied.
     */
    public const int SAUCER_WEBVIEW_EVENT_NAVIGATE = 4;

    /**
     * Emitted when an RPC message is sent.
     *
     * ```
     * fn(CData $webview, ?CData $message, int $size, ?CData $data): int // Status::SAUCER_STATE_*
     * ```
     *
     * Return {@see Status::SAUCER_STATE_HANDLED} to stop the message from
     * being passed to the remaining subscribers, or
     * {@see Status::SAUCER_STATE_UNHANDLED} to pass it on.
     *
     * The message is not guaranteed to be NUL-terminated, the `$size`
     * argument is the authoritative length: read it using
     * `\FFI::string($message, $size)`. A NULL pointer is received
     * as `null`.
     */
    public const int SAUCER_WEBVIEW_EVENT_MESSAGE = 5;

    /**
     * Emitted when a web-resource is requested.
     *
     * ```
     * fn(CData $webview, CData $url, ?CData $data): void
     * ```
     *
     * The URL is valid only during the callback, use `saucer_url_copy()`
     * to keep it.
     *
     * Note: Please note that this event behaves differently among various
     *       backends. For example, on WebKitGtk, this event will be fired
     *       less frequently in comparison to e.g. WebView2.
     */
    public const int SAUCER_WEBVIEW_EVENT_REQUEST = 6;

    /**
     * Called when the favicon changes.
     *
     * ```
     * fn(CData $webview, CData $icon, ?CData $data): void
     * ```
     *
     * The icon is valid only during the callback, use `saucer_icon_copy()`
     * to keep it.
     */
    public const int SAUCER_WEBVIEW_EVENT_FAVICON = 7;

    /**
     * Called when the document title changes.
     *
     * ```
     * fn(CData $webview, ?CData $title, int $size, ?CData $data): void
     * ```
     *
     * The title is not guaranteed to be NUL-terminated, the `$size`
     * argument is the authoritative length: read it using
     * `\FFI::string($title, $size)`. A NULL pointer is received
     * as `null`.
     */
    public const int SAUCER_WEBVIEW_EVENT_TITLE = 8;

    /**
     * Called when the web-page load progresses.
     *
     * ```
     * fn(CData $webview, int $state, ?CData $data): void // State::SAUCER_STATE_*
     * ```
     */
    public const int SAUCER_WEBVIEW_EVENT_LOAD = 9;

    private function __construct() {}
}
