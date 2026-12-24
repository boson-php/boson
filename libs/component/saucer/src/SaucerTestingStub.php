<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

use FFI\CData;
use FFI\CType;

/**
 * Every method call is passed to the handler registered for the method,
 * a call of the method without a handler fails. The handler receives the
 * call arguments and its result is returned from the call, so it must
 * match the return type of the method.
 */
final class SaucerTestingStub implements SaucerInterface
{
    /**
     * @var array<non-empty-string, callable>
     */
    private array $handlers = [];

    /**
     * @var array<non-empty-string, callable>
     */
    private array $onceHandlers = [];

    /**
     * Handles every call of the method, unless the call is intercepted
     * by a one-time handler (see {@see onMethodCall()}).
     *
     * ```
     * $saucer->addDefaultMethod('saucer_window_visible', static fn(): bool => false);
     * ```
     *
     * @param non-empty-string $method
     * @param callable|null $handler Handler receiving the call arguments,
     *        its result is returned from the call. Returns {@see null}
     *        if omitted.
     */
    public function addDefaultMethod(string $method, ?callable $handler = null): void
    {
        $this->handlers[$method] = $handler ?? static fn(): null => null;
    }

    /**
     * Handles the next call of the method only, the following calls
     * are handled by the permanent handler (see {@see addDefaultMethod()}).
     *
     * ```
     * $saucer->onMethodCall('saucer_window_visible', static fn(): bool => true);
     * ```
     *
     * @param non-empty-string $method
     * @param callable|null $handler Handler receiving the call arguments,
     *        its result is returned from the call. Returns {@see null}
     *        if omitted.
     */
    public function onMethodCall(string $method, ?callable $handler = null): void
    {
        $this->onceHandlers[$method] = $handler ?? static fn(): null => null;
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     */
    private function handle(string $method, array $args): mixed
    {
        $handler = $this->onceHandlers[$method] ?? $this->handlers[$method] ?? null;

        if ($handler === null) {
            throw new \BadMethodCallException(\sprintf(
                'Call to non-handled method %1$s(), register its handler '
                    . 'using addDefaultMethod(\'%1$s\') or onMethodCall(\'%1$s\')',
                $method,
            ));
        }

        unset($this->onceHandlers[$method]);

        return $handler(...$args);
    }

    /**
     * Creates the same error as the one PHP throws on a violation
     * of the return type of the calling method.
     *
     * @param non-empty-string $expected
     */
    private static function createTypeError(string $expected, mixed $result): \TypeError
    {
        $trace = \debug_backtrace(options: \DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2);

        return new \TypeError(\sprintf(
            '%s::%s(): Return value must be of type %s, %s returned',
            self::class,
            $trace[1]['function'] ?? '{unknown}',
            $expected,
            \get_debug_type($result),
        ));
    }

    public function new(CType|string $type, bool $owned = true, bool $persistent = false): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function boson_version(): string
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_string($result) && $result !== '', self::createTypeError('non-empty-string', $result));

        return $result;
    }

    public function boson_get_backend(): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(
            \in_array($result, [
                Backend::BOSON_BACKEND_UNKNOWN,
                Backend::BOSON_BACKEND_WEBVIEW2,
                Backend::BOSON_BACKEND_WEBKIT,
                Backend::BOSON_BACKEND_WEBKIT_GTK,
                Backend::BOSON_BACKEND_QT,
            ], true),
            self::createTypeError('Backend::BOSON_BACKEND_*', $result),
        );

        return $result;
    }

    public function boson_get_backend_str(): string
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_string($result) && $result !== '', self::createTypeError('non-empty-string', $result));

        return $result;
    }

    public function boson_error_code_canceled(): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result), self::createTypeError('int', $result));

        return $result;
    }

    public function saucer_loop_free(CData $loop): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_new(CData $app): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_loop_run(CData $loop): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_iteration(CData $loop): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_quit(CData $loop): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_new(): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_picker_options_free(CData $options): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_set_initial(CData $options, string $initial): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_set_filters(CData $options, string $filters, int $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_free(CData $desktop): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_new(CData $app): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_desktop_mouse_position(CData $desktop, CData $x, CData $y): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_file(CData $desktop, CData $options, ?CData $file, ?CData $size, ?CData $error): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_folder(CData $desktop, CData $options, ?CData $folder, ?CData $size, ?CData $error): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_files(CData $desktop, CData $options, ?CData $files, ?CData $size, ?CData $error): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_save(CData $desktop, CData $options, ?CData $location, ?CData $size, ?CData $error): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_open(CData $desktop, string $path): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_free(CData $screen): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_name(CData $screen): string
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_string($result), self::createTypeError('string', $result));

        return $result;
    }

    public function saucer_screen_size(CData $screen, CData $w, CData $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_position(CData $screen, CData $x, CData $y): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_free(CData $options): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_new(string $id): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_application_options_set_argc(CData $options, int $argc): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_set_argv(CData $options, ?CData $argv): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_set_quit_on_last_window_closed(CData $options, bool $enable): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_free(CData $app): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_new(CData $options, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_application_thread_safe(CData $app): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_application_screens(CData $app, ?CData $screens, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_post(CData $app, CData|callable $onPost, ?CData $data): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_quit(CData $app): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_run(CData $app, CData|callable $onRun, CData|callable $onFinish, ?CData $data): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(
            \is_int($result) && $result >= -2147483648 && $result <= 2147483647,
            self::createTypeError('int<-2147483648, 2147483647>', $result),
        );

        return $result;
    }

    public function saucer_application_on(CData $app, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result) && $result >= 0, self::createTypeError('int<0, max>', $result));

        return $result;
    }

    public function saucer_application_once(CData $app, int $event, CData $callback, ?CData $data): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_off(CData $app, int $event, int $id): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_off_all(CData $app, int $event): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_native(CData $app, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_version(): string
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_string($result), self::createTypeError('string', $result));

        return $result;
    }

    public function saucer_stash_data(CData $stash): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_size(CData $stash): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result) && $result >= 0, self::createTypeError('int<0, max>', $result));

        return $result;
    }

    public function saucer_stash_free(CData $stash): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_copy(CData $stash): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_from(?CData $data, int $size): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_view(CData $data, int $size): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_lazy(CData|callable $callback, ?CData $data): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_from_str(string $data): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_view_str(string $data): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_stash_new_empty(): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_icon_empty(CData $icon): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_icon_data(CData $icon): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_icon_save(CData $icon, string $path): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_free(CData $icon): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_copy(CData $icon): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_icon_new_from_file(string $path, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_icon_new_from_stash(CData $stash, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_icon_native(CData $icon, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_free(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_new(CData $app, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_window_visible(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_focused(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_minimized(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_maximized(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_resizable(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_fullscreen(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_always_on_top(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_click_through(CData $window): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_window_title(CData $window, ?CData $title, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_background(CData $window, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_decorations(CData $window): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(
            \in_array($result, [
                WindowDecoration::SAUCER_WINDOW_DECORATION_NONE,
                WindowDecoration::SAUCER_WINDOW_DECORATION_PARTIAL,
                WindowDecoration::SAUCER_WINDOW_DECORATION_FULL,
            ], true),
            self::createTypeError('WindowDecoration::SAUCER_WINDOW_DECORATION_*', $result),
        );

        return $result;
    }

    public function saucer_window_size(CData $window, CData $w, CData $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_max_size(CData $window, CData $w, CData $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_min_size(CData $window, CData $w, CData $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_position(CData $window, CData $x, CData $y): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_screen(CData $window): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_window_hide(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_show(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_close(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_focus(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_start_drag(CData $window): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_start_resize(CData $window, int $edge): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_minimized(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_maximized(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_resizable(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_fullscreen(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_always_on_top(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_click_through(CData $window, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_icon(CData $window, CData $icon): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_title(CData $window, string $title): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_background(CData $window, int $r, int $g, int $b, int $a): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_decorations(CData $window, int $decorations): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_size(CData $window, int $w, int $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_max_size(CData $window, int $w, int $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_min_size(CData $window, int $w, int $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_position(CData $window, int $x, int $y): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_on(CData $window, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result) && $result >= 0, self::createTypeError('int<0, max>', $result));

        return $result;
    }

    public function saucer_window_once(CData $window, int $event, CData $callback, ?CData $data): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_off(CData $window, int $event, int $id): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_off_all(CData $window, int $event): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_native(CData $window, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_free(CData $url): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_copy(CData $url): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_url_new_parse(string $data, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_url_new_from(string $path, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_url_new_opts(string $scheme, string $host, ?CData $port, string $path): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_url_string(CData $url, ?CData $string, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_path(CData $url, ?CData $path, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_scheme(CData $url, ?CData $scheme, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_host(CData $url, ?CData $host, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_port(CData $url, CData $port): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_url_user(CData $url, ?CData $user, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_password(CData $url, ?CData $password, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_native(CData $url, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_free(CData $response): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_new(CData $stash, string $mime): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_scheme_response_append_header(CData $response, string $name, string $value): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_set_status(CData $response, int $status): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_free(CData $request): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_copy(CData $request): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_scheme_request_url(CData $request): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_scheme_request_method(CData $request, ?CData $method, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_content(CData $request): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_scheme_request_headers(CData $request, ?CData $headers, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_free(CData $executor): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_copy(CData $executor): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_scheme_executor_reject(CData $executor, int $code): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_accept(CData $executor, CData $response): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_free(CData $request): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_copy(CData $request): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_permission_request_url(CData $request): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_permission_request_type(CData $request): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(
            \is_int($result) && $result >= 0 && $result <= 255,
            self::createTypeError('int-mask-of<PermissionType::SAUCER_PERMISSION_TYPE_*>', $result),
        );

        return $result;
    }

    public function saucer_permission_request_accept(CData $request, bool $state): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_native(CData $request, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_navigation_url(CData $nav): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_navigation_new_window(CData $nav): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_navigation_redirection(CData $nav): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_navigation_user_initiated(CData $nav): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_webview_options_free(CData $options): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_new(CData $window): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_webview_options_set_attributes(CData $options, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_persistent_cookies(CData $options, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_hardware_acceleration(CData $options, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_storage_path(CData $options, string $value): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_user_agent(CData $options, string $value): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_append_browser_flag(CData $options, string $value): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_free(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_new(CData $options, CData $error): ?CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result === null || $result instanceof CData, self::createTypeError('?FFI\CData', $result));

        return $result;
    }

    public function saucer_webview_url(CData $webview): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_webview_favicon(CData $webview): CData
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert($result instanceof CData, self::createTypeError('FFI\CData', $result));

        return $result;
    }

    public function saucer_webview_page_title(CData $webview, ?CData $title, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_dev_tools(CData $webview): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_webview_context_menu(CData $webview): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_webview_force_dark(CData $webview): bool
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_bool($result), self::createTypeError('bool', $result));

        return $result;
    }

    public function saucer_webview_background(CData $webview, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_bounds(CData $webview, CData $x, CData $y, CData $w, CData $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_url(CData $webview, CData $url): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_url_str(CData $webview, string $url): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_html(CData $webview, string $html): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_dev_tools(CData $webview, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_context_menu(CData $webview, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_force_dark(CData $webview, bool $enabled): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_background(CData $webview, int $r, int $g, int $b, int $a): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_reset_bounds(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_bounds(CData $webview, int $x, int $y, int $w, int $h): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_back(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_forward(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_reload(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_serve(CData $webview, string $path): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_embed(CData $webview, string $path, CData $content, string $mime): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_unembed_all(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_unembed(CData $webview, string $path): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_execute(CData $webview, string $code): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_inject(CData $webview, string $code, int $type, bool $noFrames, bool $clearable): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result) && $result >= 0, self::createTypeError('int<0, max>', $result));

        return $result;
    }

    public function saucer_webview_uninject_all(CData $webview): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_uninject(CData $webview, int $id): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_handle_scheme(CData $webview, string $scheme, CData|callable $handler, ?CData $data): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_remove_scheme(CData $webview, string $scheme): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_on(CData $webview, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        $result = $this->handle(__FUNCTION__, \func_get_args());

        \assert(\is_int($result) && $result >= 0, self::createTypeError('int<0, max>', $result));

        return $result;
    }

    public function saucer_webview_once(CData $webview, int $event, CData $callback, ?CData $data): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_off(CData $webview, int $event, int $id): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_off_all(CData $webview, int $event): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_register_scheme(string $scheme): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_native(CData $webview, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handle(__FUNCTION__, \func_get_args());
    }
}
