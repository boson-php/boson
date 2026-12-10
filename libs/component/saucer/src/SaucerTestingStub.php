<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

use FFI\CData;
use FFI\CType;

/**
 * An {@see SaucerInterface} implementation for testing purposes only.
 *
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
    private array $methods = [];

    /**
     * @var array<non-empty-string, callable>
     */
    private array $implementations = [];

    /**
     * Handles the next call of the method only. The handler is removed
     * before it is invoked, and the method falls back to its default
     * implementation (see {@see addDefaultMethod()}) afterwards.
     *
     * @param non-empty-string $method
     * @param callable|null $callable Handler receiving the call arguments,
     *        its result is returned from the call. Returns {@see null}
     *        if omitted.
     */
    public function onMethodCall(string $method, ?callable $callable = null): void
    {
        $this->methods[$method] = $callable ?? static fn(): null => null;
    }

    /**
     * Handles every call of the method, unless the call is intercepted
     * by a one-time handler (see {@see onMethodCall()}).
     *
     * @param non-empty-string $method
     * @param callable|null $callable Handler receiving the call arguments,
     *        its result is returned from the call. Returns {@see null}
     *        if omitted.
     */
    public function addDefaultMethod(string $method, ?callable $callable = null): void
    {
        $this->implementations[$method] = $callable ?? static fn(): null => null;
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     */
    private function handle(string $method, array $args): mixed
    {
        $callback = $this->methods[$method] ?? $this->implementations[$method] ?? null;

        if ($callback === null) {
            throw new \BadMethodCallException(\sprintf(
                'Call to non-handled method %s() of testing proxy',
                $method,
            ));
        }

        unset($this->methods[$method]);

        return $callback(...$args);
    }

    /**
     * @param non-empty-string $method
     */
    private static function invalidResult(string $method, string $expected, mixed $result): \UnexpectedValueException
    {
        return new \UnexpectedValueException(\sprintf(
            'Handler of %s() must return %s, %s returned',
            $method,
            $expected,
            \get_debug_type($result),
        ));
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     */
    private function handleVoid(string $method, array $args): void
    {
        $this->handle($method, $args);
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     * @throws \UnexpectedValueException in case of the handler result does
     *         not match the return type of the method
     */
    private function handleCData(string $method, array $args): CData
    {
        $result = $this->handle($method, $args);

        if ($result instanceof CData) {
            return $result;
        }

        throw self::invalidResult($method, CData::class, $result);
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     * @throws \UnexpectedValueException in case of the handler result does
     *         not match the return type of the method
     */
    private function handleNullableCData(string $method, array $args): ?CData
    {
        $result = $this->handle($method, $args);

        if ($result === null || $result instanceof CData) {
            return $result;
        }

        throw self::invalidResult($method, '?' . CData::class, $result);
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     * @throws \UnexpectedValueException in case of the handler result does
     *         not match the return type of the method
     */
    private function handleInt(string $method, array $args): int
    {
        $result = $this->handle($method, $args);

        if (\is_int($result)) {
            return $result;
        }

        throw self::invalidResult($method, 'int', $result);
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     * @throws \UnexpectedValueException in case of the handler result does
     *         not match the return type of the method
     */
    private function handleBool(string $method, array $args): bool
    {
        $result = $this->handle($method, $args);

        if (\is_bool($result)) {
            return $result;
        }

        throw self::invalidResult($method, 'bool', $result);
    }

    /**
     * @param non-empty-string $method
     * @param array<array-key, mixed> $args
     *
     * @throws \BadMethodCallException in case of the method has no handler
     * @throws \UnexpectedValueException in case of the handler result does
     *         not match the return type of the method
     */
    private function handleString(string $method, array $args): string
    {
        $result = $this->handle($method, $args);

        if (\is_string($result)) {
            return $result;
        }

        throw self::invalidResult($method, 'string', $result);
    }

    public function new(CType|string $type, bool $owned = true, bool $persistent = false): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function boson_version(): string
    {
        return $this->handleString(__FUNCTION__, \func_get_args());
    }

    public function boson_get_backend(): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function boson_get_backend_str(): string
    {
        return $this->handleString(__FUNCTION__, \func_get_args());
    }

    public function boson_error_code_canceled(): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_free(CData $loop): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_new(CData $app): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_run(CData $loop): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_iteration(CData $loop): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_loop_quit(CData $loop): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_new(): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_free(CData $options): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_set_initial(CData $options, string $initial): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_options_set_filters(CData $options, string $filters, int $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_free(CData $desktop): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_new(CData $app): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_mouse_position(CData $desktop, CData $x, CData $y): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_file(CData $desktop, CData $options, ?CData $file, ?CData $size, ?CData $error): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_folder(CData $desktop, CData $options, ?CData $folder, ?CData $size, ?CData $error): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_pick_files(CData $desktop, CData $options, ?CData $files, ?CData $size, ?CData $error): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_picker_save(CData $desktop, CData $options, ?CData $location, ?CData $size, ?CData $error): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_desktop_open(CData $desktop, string $path): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_free(CData $screen): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_name(CData $screen): string
    {
        return $this->handleString(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_size(CData $screen, CData $w, CData $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_screen_position(CData $screen, CData $x, CData $y): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_free(CData $options): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_new(string $id): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_set_argc(CData $options, int $argc): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_set_argv(CData $options, ?CData $argv): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_options_set_quit_on_last_window_closed(CData $options, bool $enable): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_free(CData $app): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_new(CData $options, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_thread_safe(CData $app): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_screens(CData $app, ?CData $screens, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_post(CData $app, CData|callable $onPost, ?CData $data): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_quit(CData $app): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_run(CData $app, CData|callable $onRun, CData|callable $onFinish, ?CData $data): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_on(CData $app, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_once(CData $app, int $event, CData $callback, ?CData $data): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_off(CData $app, int $event, int $id): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_off_all(CData $app, int $event): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_application_native(CData $app, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_version(): string
    {
        return $this->handleString(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_data(CData $stash): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_size(CData $stash): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_free(CData $stash): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_copy(CData $stash): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_from(?CData $data, int $size): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_view(CData $data, int $size): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_lazy(CData|callable $callback, ?CData $data): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_from_str(string $data): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_view_str(string $data): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_stash_new_empty(): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_empty(CData $icon): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_data(CData $icon): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_save(CData $icon, string $path): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_free(CData $icon): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_copy(CData $icon): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_new_from_file(string $path, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_new_from_stash(CData $stash, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_icon_native(CData $icon, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_free(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_new(CData $app, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_visible(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_focused(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_minimized(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_maximized(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_resizable(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_fullscreen(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_always_on_top(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_click_through(CData $window): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_title(CData $window, ?CData $title, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_background(CData $window, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_decorations(CData $window): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_size(CData $window, CData $w, CData $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_max_size(CData $window, CData $w, CData $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_min_size(CData $window, CData $w, CData $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_position(CData $window, CData $x, CData $y): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_screen(CData $window): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_hide(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_show(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_close(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_focus(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_start_drag(CData $window): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_start_resize(CData $window, int $edge): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_minimized(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_maximized(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_resizable(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_fullscreen(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_always_on_top(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_click_through(CData $window, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_icon(CData $window, CData $icon): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_title(CData $window, string $title): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_background(CData $window, int $r, int $g, int $b, int $a): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_decorations(CData $window, int $decorations): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_size(CData $window, int $w, int $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_max_size(CData $window, int $w, int $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_min_size(CData $window, int $w, int $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_set_position(CData $window, int $x, int $y): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_on(CData $window, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_once(CData $window, int $event, CData $callback, ?CData $data): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_off(CData $window, int $event, int $id): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_off_all(CData $window, int $event): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_window_native(CData $window, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_free(CData $url): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_copy(CData $url): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_new_parse(string $data, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_new_from(string $path, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_new_opts(string $scheme, string $host, ?CData $port, string $path): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_string(CData $url, ?CData $string, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_path(CData $url, ?CData $path, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_scheme(CData $url, ?CData $scheme, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_host(CData $url, ?CData $host, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_port(CData $url, CData $port): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_user(CData $url, ?CData $user, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_password(CData $url, ?CData $password, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_url_native(CData $url, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_free(CData $response): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_new(CData $stash, string $mime): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_append_header(CData $response, string $name, string $value): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_response_set_status(CData $response, int $status): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_free(CData $request): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_copy(CData $request): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_url(CData $request): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_method(CData $request, ?CData $method, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_content(CData $request): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_request_headers(CData $request, ?CData $headers, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_free(CData $executor): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_copy(CData $executor): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_reject(CData $executor, int $code): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_scheme_executor_accept(CData $executor, CData $response): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_free(CData $request): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_copy(CData $request): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_url(CData $request): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_type(CData $request): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_accept(CData $request, bool $state): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_permission_request_native(CData $request, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_navigation_url(CData $nav): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_navigation_new_window(CData $nav): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_navigation_redirection(CData $nav): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_navigation_user_initiated(CData $nav): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_free(CData $options): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_new(CData $window): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_attributes(CData $options, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_persistent_cookies(CData $options, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_hardware_acceleration(CData $options, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_storage_path(CData $options, string $value): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_set_user_agent(CData $options, string $value): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_options_append_browser_flag(CData $options, string $value): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_free(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_new(CData $options, CData $error): ?CData
    {
        return $this->handleNullableCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_url(CData $webview): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_favicon(CData $webview): CData
    {
        return $this->handleCData(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_page_title(CData $webview, ?CData $title, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_dev_tools(CData $webview): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_context_menu(CData $webview): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_force_dark(CData $webview): bool
    {
        return $this->handleBool(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_background(CData $webview, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_bounds(CData $webview, CData $x, CData $y, CData $w, CData $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_url(CData $webview, CData $url): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_url_str(CData $webview, string $url): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_html(CData $webview, string $html): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_dev_tools(CData $webview, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_context_menu(CData $webview, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_force_dark(CData $webview, bool $enabled): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_background(CData $webview, int $r, int $g, int $b, int $a): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_reset_bounds(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_set_bounds(CData $webview, int $x, int $y, int $w, int $h): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_back(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_forward(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_reload(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_serve(CData $webview, string $path): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_embed(CData $webview, string $path, CData $content, string $mime): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_unembed_all(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_unembed(CData $webview, string $path): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_execute(CData $webview, string $code): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_inject(CData $webview, string $code, int $type, bool $noFrames, bool $clearable): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_uninject_all(CData $webview): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_uninject(CData $webview, int $id): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_handle_scheme(CData $webview, string $scheme, CData|callable $handler, ?CData $data): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_remove_scheme(CData $webview, string $scheme): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_on(CData $webview, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->handleInt(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_once(CData $webview, int $event, CData $callback, ?CData $data): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_off(CData $webview, int $event, int $id): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_off_all(CData $webview, int $event): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_register_scheme(string $scheme): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }

    public function saucer_webview_native(CData $webview, int $idx, ?CData $result, ?CData $size): void
    {
        $this->handleVoid(__FUNCTION__, \func_get_args());
    }
}
