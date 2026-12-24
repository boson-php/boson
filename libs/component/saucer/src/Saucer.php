<?php

declare(strict_types=1);

namespace Boson\Component\Saucer;

use Boson\Component\Saucer\Exception\Environment\UnsupportedArchitectureException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedOperatingSystemException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedVersionException;
use Boson\Component\Saucer\Exception\InvalidLibraryException;
use Boson\Component\Saucer\Loader\LibraryLocator;
use Boson\Component\Saucer\Validator\VersionChecker;
use FFI\CData;
use FFI\CType;
use FFI\Env\Exception\EnvironmentException as FFIEnvironmentException;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;
use FFI\ParserException;

final readonly class Saucer implements SaucerInterface
{
    private \FFI $ffi;

    /**
     * The C functions of the library.
     *
     * @var SaucerInterface
     */
    private object $functions;

    /**
     * @param non-empty-string $library
     *
     * @throws FFIEnvironmentException in case of the FFI extension
     *         is not available
     * @throws InvalidLibraryException in case of the library file does
     *         not exist
     * @throws FFIException in case of the library cannot be loaded
     * @throws UnsupportedVersionException in case of the version of the
     *         library is not supported
     */
    public function __construct(string $library, bool $validateVersion = true)
    {
        Runtime::assertAvailable();

        if (!\is_file($library)) {
            throw InvalidLibraryException::becauseFileNotFound($library);
        }

        $this->ffi = \FFI::cdef(
            code: (string) \file_get_contents(__FILE__, offset: __COMPILER_HALT_OFFSET__),
            lib: $library,
        );

        // FFI exposes each C function as a method of the same name, while
        // the set of these methods is unknown to static analysis
        /** @var SaucerInterface $functions */
        $functions = $this->ffi; // @phpstan-ignore varTag.nativeType

        $this->functions = $functions;

        if ($validateVersion) {
            VersionChecker::check($this->boson_version());
        }
    }

    /**
     * Loads the library bundled for the current environment.
     *
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         bundled library for the current operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         bundled library for the current CPU architecture
     * @throws FFIEnvironmentException in case of the FFI extension
     *         is not available
     * @throws InvalidLibraryException in case of the library file does
     *         not exist
     * @throws FFIException in case of the library cannot be loaded
     * @throws UnsupportedVersionException in case of the version of the
     *         library is not supported
     */
    public static function createFromGlobals(LibraryLocator $locator = new LibraryLocator()): self
    {
        return new self($locator->pathname);
    }

    /**
     * @throws ParserException in case of the type declaration is invalid
     */
    public function new(CType|string $type, bool $owned = true, bool $persistent = false): CData
    {
        return $this->ffi->new($type, $owned, $persistent);
    }

    /**
     * @throws ParserException in case of the type declaration is invalid
     */
    public function cast(CType|string $type, CData|int|float|bool|null $ptr): CData
    {
        return $this->ffi->cast($type, $ptr);
    }

    public function boson_version(): string
    {
        return $this->functions->boson_version();
    }

    public function boson_get_backend(): int
    {
        return $this->functions->boson_get_backend();
    }

    public function boson_get_backend_str(): string
    {
        return $this->functions->boson_get_backend_str();
    }

    public function boson_error_code_canceled(): int
    {
        return $this->functions->boson_error_code_canceled();
    }

    public function saucer_loop_free(CData $loop): void
    {
        $this->functions->saucer_loop_free($loop);
    }

    public function saucer_loop_new(CData $app): CData
    {
        return $this->functions->saucer_loop_new($app);
    }

    public function saucer_loop_run(CData $loop): void
    {
        $this->functions->saucer_loop_run($loop);
    }

    public function saucer_loop_iteration(CData $loop): void
    {
        $this->functions->saucer_loop_iteration($loop);
    }

    public function saucer_loop_quit(CData $loop): void
    {
        $this->functions->saucer_loop_quit($loop);
    }

    public function saucer_picker_options_new(): CData
    {
        return $this->functions->saucer_picker_options_new();
    }

    public function saucer_picker_options_free(CData $options): void
    {
        $this->functions->saucer_picker_options_free($options);
    }

    public function saucer_picker_options_set_initial(CData $options, string $initial): void
    {
        $this->functions->saucer_picker_options_set_initial($options, $initial);
    }

    public function saucer_picker_options_set_filters(CData $options, string $filters, int $size): void
    {
        $this->functions->saucer_picker_options_set_filters($options, $filters, $size);
    }

    public function saucer_desktop_free(CData $desktop): void
    {
        $this->functions->saucer_desktop_free($desktop);
    }

    public function saucer_desktop_new(CData $app): CData
    {
        return $this->functions->saucer_desktop_new($app);
    }

    public function saucer_desktop_mouse_position(CData $desktop, CData $x, CData $y): void
    {
        $this->functions->saucer_desktop_mouse_position($desktop, $x, $y);
    }

    public function saucer_picker_pick_file(CData $desktop, CData $options, ?CData $file, ?CData $size, ?CData $error): void
    {
        $this->functions->saucer_picker_pick_file($desktop, $options, $file, $size, $error);
    }

    public function saucer_picker_pick_folder(CData $desktop, CData $options, ?CData $folder, ?CData $size, ?CData $error): void
    {
        $this->functions->saucer_picker_pick_folder($desktop, $options, $folder, $size, $error);
    }

    public function saucer_picker_pick_files(CData $desktop, CData $options, ?CData $files, ?CData $size, ?CData $error): void
    {
        $this->functions->saucer_picker_pick_files($desktop, $options, $files, $size, $error);
    }

    public function saucer_picker_save(CData $desktop, CData $options, ?CData $location, ?CData $size, ?CData $error): void
    {
        $this->functions->saucer_picker_save($desktop, $options, $location, $size, $error);
    }

    public function saucer_desktop_open(CData $desktop, string $path): void
    {
        $this->functions->saucer_desktop_open($desktop, $path);
    }

    public function saucer_screen_free(CData $screen): void
    {
        $this->functions->saucer_screen_free($screen);
    }

    public function saucer_screen_name(CData $screen): string
    {
        return $this->functions->saucer_screen_name($screen);
    }

    public function saucer_screen_size(CData $screen, CData $w, CData $h): void
    {
        $this->functions->saucer_screen_size($screen, $w, $h);
    }

    public function saucer_screen_position(CData $screen, CData $x, CData $y): void
    {
        $this->functions->saucer_screen_position($screen, $x, $y);
    }

    public function saucer_application_options_free(CData $options): void
    {
        $this->functions->saucer_application_options_free($options);
    }

    public function saucer_application_options_new(string $id): CData
    {
        return $this->functions->saucer_application_options_new($id);
    }

    public function saucer_application_options_set_argc(CData $options, int $argc): void
    {
        $this->functions->saucer_application_options_set_argc($options, $argc);
    }

    public function saucer_application_options_set_argv(CData $options, ?CData $argv): void
    {
        $this->functions->saucer_application_options_set_argv($options, $argv);
    }

    public function saucer_application_options_set_quit_on_last_window_closed(CData $options, bool $enable): void
    {
        $this->functions->saucer_application_options_set_quit_on_last_window_closed($options, $enable);
    }

    public function saucer_application_free(CData $app): void
    {
        $this->functions->saucer_application_free($app);
    }

    public function saucer_application_new(CData $options, CData $error): ?CData
    {
        return $this->functions->saucer_application_new($options, $error);
    }

    public function saucer_application_thread_safe(CData $app): bool
    {
        return $this->functions->saucer_application_thread_safe($app);
    }

    public function saucer_application_screens(CData $app, ?CData $screens, ?CData $size): void
    {
        $this->functions->saucer_application_screens($app, $screens, $size);
    }

    public function saucer_application_post(CData $app, CData|callable $onPost, ?CData $data): void
    {
        $this->functions->saucer_application_post($app, $onPost, $data);
    }

    public function saucer_application_quit(CData $app): void
    {
        $this->functions->saucer_application_quit($app);
    }

    public function saucer_application_run(CData $app, CData|callable $onRun, CData|callable $onFinish, ?CData $data): int
    {
        return $this->functions->saucer_application_run($app, $onRun, $onFinish, $data);
    }

    public function saucer_application_on(CData $app, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->functions->saucer_application_on($app, $event, $callback, $clearable, $data);
    }

    public function saucer_application_once(CData $app, int $event, CData $callback, ?CData $data): void
    {
        $this->functions->saucer_application_once($app, $event, $callback, $data);
    }

    public function saucer_application_off(CData $app, int $event, int $id): void
    {
        $this->functions->saucer_application_off($app, $event, $id);
    }

    public function saucer_application_off_all(CData $app, int $event): void
    {
        $this->functions->saucer_application_off_all($app, $event);
    }

    public function saucer_application_native(CData $app, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_application_native($app, $idx, $result, $size);
    }

    public function saucer_version(): string
    {
        return $this->functions->saucer_version();
    }

    public function saucer_stash_data(CData $stash): ?CData
    {
        return $this->functions->saucer_stash_data($stash);
    }

    public function saucer_stash_size(CData $stash): int
    {
        return $this->functions->saucer_stash_size($stash);
    }

    public function saucer_stash_free(CData $stash): void
    {
        $this->functions->saucer_stash_free($stash);
    }

    public function saucer_stash_copy(CData $stash): CData
    {
        return $this->functions->saucer_stash_copy($stash);
    }

    public function saucer_stash_new_from(?CData $data, int $size): CData
    {
        return $this->functions->saucer_stash_new_from($data, $size);
    }

    public function saucer_stash_new_view(CData $data, int $size): CData
    {
        return $this->functions->saucer_stash_new_view($data, $size);
    }

    public function saucer_stash_new_lazy(CData|callable $callback, ?CData $data): CData
    {
        return $this->functions->saucer_stash_new_lazy($callback, $data);
    }

    public function saucer_stash_new_from_str(string $data): CData
    {
        return $this->functions->saucer_stash_new_from_str($data);
    }

    public function saucer_stash_new_view_str(string $data): CData
    {
        return $this->functions->saucer_stash_new_view_str($data);
    }

    public function saucer_stash_new_empty(): CData
    {
        return $this->functions->saucer_stash_new_empty();
    }

    public function saucer_icon_empty(CData $icon): bool
    {
        return $this->functions->saucer_icon_empty($icon);
    }

    public function saucer_icon_data(CData $icon): CData
    {
        return $this->functions->saucer_icon_data($icon);
    }

    public function saucer_icon_save(CData $icon, string $path): void
    {
        $this->functions->saucer_icon_save($icon, $path);
    }

    public function saucer_icon_free(CData $icon): void
    {
        $this->functions->saucer_icon_free($icon);
    }

    public function saucer_icon_copy(CData $icon): CData
    {
        return $this->functions->saucer_icon_copy($icon);
    }

    public function saucer_icon_new_from_file(string $path, CData $error): ?CData
    {
        return $this->functions->saucer_icon_new_from_file($path, $error);
    }

    public function saucer_icon_new_from_stash(CData $stash, CData $error): ?CData
    {
        return $this->functions->saucer_icon_new_from_stash($stash, $error);
    }

    public function saucer_icon_native(CData $icon, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_icon_native($icon, $idx, $result, $size);
    }

    public function saucer_window_free(CData $window): void
    {
        $this->functions->saucer_window_free($window);
    }

    public function saucer_window_new(CData $app, CData $error): ?CData
    {
        return $this->functions->saucer_window_new($app, $error);
    }

    public function saucer_window_visible(CData $window): bool
    {
        return $this->functions->saucer_window_visible($window);
    }

    public function saucer_window_focused(CData $window): bool
    {
        return $this->functions->saucer_window_focused($window);
    }

    public function saucer_window_minimized(CData $window): bool
    {
        return $this->functions->saucer_window_minimized($window);
    }

    public function saucer_window_maximized(CData $window): bool
    {
        return $this->functions->saucer_window_maximized($window);
    }

    public function saucer_window_resizable(CData $window): bool
    {
        return $this->functions->saucer_window_resizable($window);
    }

    public function saucer_window_fullscreen(CData $window): bool
    {
        return $this->functions->saucer_window_fullscreen($window);
    }

    public function saucer_window_always_on_top(CData $window): bool
    {
        return $this->functions->saucer_window_always_on_top($window);
    }

    public function saucer_window_click_through(CData $window): bool
    {
        return $this->functions->saucer_window_click_through($window);
    }

    public function saucer_window_title(CData $window, ?CData $title, ?CData $size): void
    {
        $this->functions->saucer_window_title($window, $title, $size);
    }

    public function saucer_window_background(CData $window, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->functions->saucer_window_background($window, $r, $g, $b, $a);
    }

    public function saucer_window_decorations(CData $window): int
    {
        return $this->functions->saucer_window_decorations($window);
    }

    public function saucer_window_size(CData $window, CData $w, CData $h): void
    {
        $this->functions->saucer_window_size($window, $w, $h);
    }

    public function saucer_window_max_size(CData $window, CData $w, CData $h): void
    {
        $this->functions->saucer_window_max_size($window, $w, $h);
    }

    public function saucer_window_min_size(CData $window, CData $w, CData $h): void
    {
        $this->functions->saucer_window_min_size($window, $w, $h);
    }

    public function saucer_window_position(CData $window, CData $x, CData $y): void
    {
        $this->functions->saucer_window_position($window, $x, $y);
    }

    public function saucer_window_screen(CData $window): CData
    {
        return $this->functions->saucer_window_screen($window);
    }

    public function saucer_window_hide(CData $window): void
    {
        $this->functions->saucer_window_hide($window);
    }

    public function saucer_window_show(CData $window): void
    {
        $this->functions->saucer_window_show($window);
    }

    public function saucer_window_close(CData $window): void
    {
        $this->functions->saucer_window_close($window);
    }

    public function saucer_window_focus(CData $window): void
    {
        $this->functions->saucer_window_focus($window);
    }

    public function saucer_window_start_drag(CData $window): void
    {
        $this->functions->saucer_window_start_drag($window);
    }

    public function saucer_window_start_resize(CData $window, int $edge): void
    {
        $this->functions->saucer_window_start_resize($window, $edge);
    }

    public function saucer_window_set_minimized(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_minimized($window, $state);
    }

    public function saucer_window_set_maximized(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_maximized($window, $state);
    }

    public function saucer_window_set_resizable(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_resizable($window, $state);
    }

    public function saucer_window_set_fullscreen(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_fullscreen($window, $state);
    }

    public function saucer_window_set_always_on_top(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_always_on_top($window, $state);
    }

    public function saucer_window_set_click_through(CData $window, bool $state): void
    {
        $this->functions->saucer_window_set_click_through($window, $state);
    }

    public function saucer_window_set_icon(CData $window, CData $icon): void
    {
        $this->functions->saucer_window_set_icon($window, $icon);
    }

    public function saucer_window_set_title(CData $window, string $title): void
    {
        $this->functions->saucer_window_set_title($window, $title);
    }

    public function saucer_window_set_background(CData $window, int $r, int $g, int $b, int $a): void
    {
        $this->functions->saucer_window_set_background($window, $r, $g, $b, $a);
    }

    public function saucer_window_set_decorations(CData $window, int $decorations): void
    {
        $this->functions->saucer_window_set_decorations($window, $decorations);
    }

    public function saucer_window_set_size(CData $window, int $w, int $h): void
    {
        $this->functions->saucer_window_set_size($window, $w, $h);
    }

    public function saucer_window_set_max_size(CData $window, int $w, int $h): void
    {
        $this->functions->saucer_window_set_max_size($window, $w, $h);
    }

    public function saucer_window_set_min_size(CData $window, int $w, int $h): void
    {
        $this->functions->saucer_window_set_min_size($window, $w, $h);
    }

    public function saucer_window_set_position(CData $window, int $x, int $y): void
    {
        $this->functions->saucer_window_set_position($window, $x, $y);
    }

    public function saucer_window_on(CData $window, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->functions->saucer_window_on($window, $event, $callback, $clearable, $data);
    }

    public function saucer_window_once(CData $window, int $event, CData $callback, ?CData $data): void
    {
        $this->functions->saucer_window_once($window, $event, $callback, $data);
    }

    public function saucer_window_off(CData $window, int $event, int $id): void
    {
        $this->functions->saucer_window_off($window, $event, $id);
    }

    public function saucer_window_off_all(CData $window, int $event): void
    {
        $this->functions->saucer_window_off_all($window, $event);
    }

    public function saucer_window_native(CData $window, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_window_native($window, $idx, $result, $size);
    }

    public function saucer_url_free(CData $url): void
    {
        $this->functions->saucer_url_free($url);
    }

    public function saucer_url_copy(CData $url): CData
    {
        return $this->functions->saucer_url_copy($url);
    }

    public function saucer_url_new_parse(string $data, CData $error): ?CData
    {
        return $this->functions->saucer_url_new_parse($data, $error);
    }

    public function saucer_url_new_from(string $path, CData $error): ?CData
    {
        return $this->functions->saucer_url_new_from($path, $error);
    }

    public function saucer_url_new_opts(string $scheme, string $host, ?CData $port, string $path): CData
    {
        return $this->functions->saucer_url_new_opts($scheme, $host, $port, $path);
    }

    public function saucer_url_string(CData $url, ?CData $string, ?CData $size): void
    {
        $this->functions->saucer_url_string($url, $string, $size);
    }

    public function saucer_url_path(CData $url, ?CData $path, ?CData $size): void
    {
        $this->functions->saucer_url_path($url, $path, $size);
    }

    public function saucer_url_scheme(CData $url, ?CData $scheme, ?CData $size): void
    {
        $this->functions->saucer_url_scheme($url, $scheme, $size);
    }

    public function saucer_url_host(CData $url, ?CData $host, ?CData $size): void
    {
        $this->functions->saucer_url_host($url, $host, $size);
    }

    public function saucer_url_port(CData $url, CData $port): bool
    {
        return $this->functions->saucer_url_port($url, $port);
    }

    public function saucer_url_user(CData $url, ?CData $user, ?CData $size): void
    {
        $this->functions->saucer_url_user($url, $user, $size);
    }

    public function saucer_url_password(CData $url, ?CData $password, ?CData $size): void
    {
        $this->functions->saucer_url_password($url, $password, $size);
    }

    public function saucer_url_native(CData $url, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_url_native($url, $idx, $result, $size);
    }

    public function saucer_scheme_response_free(CData $response): void
    {
        $this->functions->saucer_scheme_response_free($response);
    }

    public function saucer_scheme_response_new(CData $stash, string $mime): CData
    {
        return $this->functions->saucer_scheme_response_new($stash, $mime);
    }

    public function saucer_scheme_response_append_header(CData $response, string $name, string $value): void
    {
        $this->functions->saucer_scheme_response_append_header($response, $name, $value);
    }

    public function saucer_scheme_response_set_status(CData $response, int $status): void
    {
        $this->functions->saucer_scheme_response_set_status($response, $status);
    }

    public function saucer_scheme_request_free(CData $request): void
    {
        $this->functions->saucer_scheme_request_free($request);
    }

    public function saucer_scheme_request_copy(CData $request): CData
    {
        return $this->functions->saucer_scheme_request_copy($request);
    }

    public function saucer_scheme_request_url(CData $request): CData
    {
        return $this->functions->saucer_scheme_request_url($request);
    }

    public function saucer_scheme_request_method(CData $request, ?CData $method, ?CData $size): void
    {
        $this->functions->saucer_scheme_request_method($request, $method, $size);
    }

    public function saucer_scheme_request_content(CData $request): CData
    {
        return $this->functions->saucer_scheme_request_content($request);
    }

    public function saucer_scheme_request_headers(CData $request, ?CData $headers, ?CData $size): void
    {
        $this->functions->saucer_scheme_request_headers($request, $headers, $size);
    }

    public function saucer_scheme_executor_free(CData $executor): void
    {
        $this->functions->saucer_scheme_executor_free($executor);
    }

    public function saucer_scheme_executor_copy(CData $executor): CData
    {
        return $this->functions->saucer_scheme_executor_copy($executor);
    }

    public function saucer_scheme_executor_reject(CData $executor, int $code): void
    {
        $this->functions->saucer_scheme_executor_reject($executor, $code);
    }

    public function saucer_scheme_executor_accept(CData $executor, CData $response): void
    {
        $this->functions->saucer_scheme_executor_accept($executor, $response);
    }

    public function saucer_permission_request_free(CData $request): void
    {
        $this->functions->saucer_permission_request_free($request);
    }

    public function saucer_permission_request_copy(CData $request): CData
    {
        return $this->functions->saucer_permission_request_copy($request);
    }

    public function saucer_permission_request_url(CData $request): CData
    {
        return $this->functions->saucer_permission_request_url($request);
    }

    public function saucer_permission_request_type(CData $request): int
    {
        return $this->functions->saucer_permission_request_type($request);
    }

    public function saucer_permission_request_accept(CData $request, bool $state): void
    {
        $this->functions->saucer_permission_request_accept($request, $state);
    }

    public function saucer_permission_request_native(CData $request, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_permission_request_native($request, $idx, $result, $size);
    }

    public function saucer_navigation_url(CData $nav): CData
    {
        return $this->functions->saucer_navigation_url($nav);
    }

    public function saucer_navigation_new_window(CData $nav): bool
    {
        return $this->functions->saucer_navigation_new_window($nav);
    }

    public function saucer_navigation_redirection(CData $nav): bool
    {
        return $this->functions->saucer_navigation_redirection($nav);
    }

    public function saucer_navigation_user_initiated(CData $nav): bool
    {
        return $this->functions->saucer_navigation_user_initiated($nav);
    }

    public function saucer_webview_options_free(CData $options): void
    {
        $this->functions->saucer_webview_options_free($options);
    }

    public function saucer_webview_options_new(CData $window): CData
    {
        return $this->functions->saucer_webview_options_new($window);
    }

    public function saucer_webview_options_set_attributes(CData $options, bool $enabled): void
    {
        $this->functions->saucer_webview_options_set_attributes($options, $enabled);
    }

    public function saucer_webview_options_set_persistent_cookies(CData $options, bool $enabled): void
    {
        $this->functions->saucer_webview_options_set_persistent_cookies($options, $enabled);
    }

    public function saucer_webview_options_set_hardware_acceleration(CData $options, bool $enabled): void
    {
        $this->functions->saucer_webview_options_set_hardware_acceleration($options, $enabled);
    }

    public function saucer_webview_options_set_storage_path(CData $options, string $value): void
    {
        $this->functions->saucer_webview_options_set_storage_path($options, $value);
    }

    public function saucer_webview_options_set_user_agent(CData $options, string $value): void
    {
        $this->functions->saucer_webview_options_set_user_agent($options, $value);
    }

    public function saucer_webview_options_append_browser_flag(CData $options, string $value): void
    {
        $this->functions->saucer_webview_options_append_browser_flag($options, $value);
    }

    public function saucer_webview_free(CData $webview): void
    {
        $this->functions->saucer_webview_free($webview);
    }

    public function saucer_webview_new(CData $options, CData $error): ?CData
    {
        return $this->functions->saucer_webview_new($options, $error);
    }

    public function saucer_webview_url(CData $webview): CData
    {
        return $this->functions->saucer_webview_url($webview);
    }

    public function saucer_webview_favicon(CData $webview): CData
    {
        return $this->functions->saucer_webview_favicon($webview);
    }

    public function saucer_webview_page_title(CData $webview, ?CData $title, ?CData $size): void
    {
        $this->functions->saucer_webview_page_title($webview, $title, $size);
    }

    public function saucer_webview_dev_tools(CData $webview): bool
    {
        return $this->functions->saucer_webview_dev_tools($webview);
    }

    public function saucer_webview_context_menu(CData $webview): bool
    {
        return $this->functions->saucer_webview_context_menu($webview);
    }

    public function saucer_webview_force_dark(CData $webview): bool
    {
        return $this->functions->saucer_webview_force_dark($webview);
    }

    public function saucer_webview_background(CData $webview, CData $r, CData $g, CData $b, CData $a): void
    {
        $this->functions->saucer_webview_background($webview, $r, $g, $b, $a);
    }

    public function saucer_webview_bounds(CData $webview, CData $x, CData $y, CData $w, CData $h): void
    {
        $this->functions->saucer_webview_bounds($webview, $x, $y, $w, $h);
    }

    public function saucer_webview_set_url(CData $webview, CData $url): void
    {
        $this->functions->saucer_webview_set_url($webview, $url);
    }

    public function saucer_webview_set_url_str(CData $webview, string $url): void
    {
        $this->functions->saucer_webview_set_url_str($webview, $url);
    }

    public function saucer_webview_set_html(CData $webview, string $html): void
    {
        $this->functions->saucer_webview_set_html($webview, $html);
    }

    public function saucer_webview_set_dev_tools(CData $webview, bool $enabled): void
    {
        $this->functions->saucer_webview_set_dev_tools($webview, $enabled);
    }

    public function saucer_webview_set_context_menu(CData $webview, bool $enabled): void
    {
        $this->functions->saucer_webview_set_context_menu($webview, $enabled);
    }

    public function saucer_webview_set_force_dark(CData $webview, bool $enabled): void
    {
        $this->functions->saucer_webview_set_force_dark($webview, $enabled);
    }

    public function saucer_webview_set_background(CData $webview, int $r, int $g, int $b, int $a): void
    {
        $this->functions->saucer_webview_set_background($webview, $r, $g, $b, $a);
    }

    public function saucer_webview_reset_bounds(CData $webview): void
    {
        $this->functions->saucer_webview_reset_bounds($webview);
    }

    public function saucer_webview_set_bounds(CData $webview, int $x, int $y, int $w, int $h): void
    {
        $this->functions->saucer_webview_set_bounds($webview, $x, $y, $w, $h);
    }

    public function saucer_webview_back(CData $webview): void
    {
        $this->functions->saucer_webview_back($webview);
    }

    public function saucer_webview_forward(CData $webview): void
    {
        $this->functions->saucer_webview_forward($webview);
    }

    public function saucer_webview_reload(CData $webview): void
    {
        $this->functions->saucer_webview_reload($webview);
    }

    public function saucer_webview_serve(CData $webview, string $path): void
    {
        $this->functions->saucer_webview_serve($webview, $path);
    }

    public function saucer_webview_embed(CData $webview, string $path, CData $content, string $mime): void
    {
        $this->functions->saucer_webview_embed($webview, $path, $content, $mime);
    }

    public function saucer_webview_unembed_all(CData $webview): void
    {
        $this->functions->saucer_webview_unembed_all($webview);
    }

    public function saucer_webview_unembed(CData $webview, string $path): void
    {
        $this->functions->saucer_webview_unembed($webview, $path);
    }

    public function saucer_webview_execute(CData $webview, string $code): void
    {
        $this->functions->saucer_webview_execute($webview, $code);
    }

    public function saucer_webview_inject(CData $webview, string $code, int $type, bool $noFrames, bool $clearable): int
    {
        return $this->functions->saucer_webview_inject($webview, $code, $type, $noFrames, $clearable);
    }

    public function saucer_webview_uninject_all(CData $webview): void
    {
        $this->functions->saucer_webview_uninject_all($webview);
    }

    public function saucer_webview_uninject(CData $webview, int $id): void
    {
        $this->functions->saucer_webview_uninject($webview, $id);
    }

    public function saucer_webview_handle_scheme(CData $webview, string $scheme, CData|callable $handler, ?CData $data): void
    {
        $this->functions->saucer_webview_handle_scheme($webview, $scheme, $handler, $data);
    }

    public function saucer_webview_remove_scheme(CData $webview, string $scheme): void
    {
        $this->functions->saucer_webview_remove_scheme($webview, $scheme);
    }

    public function saucer_webview_on(CData $webview, int $event, CData $callback, bool $clearable, ?CData $data): int
    {
        return $this->functions->saucer_webview_on($webview, $event, $callback, $clearable, $data);
    }

    public function saucer_webview_once(CData $webview, int $event, CData $callback, ?CData $data): void
    {
        $this->functions->saucer_webview_once($webview, $event, $callback, $data);
    }

    public function saucer_webview_off(CData $webview, int $event, int $id): void
    {
        $this->functions->saucer_webview_off($webview, $event, $id);
    }

    public function saucer_webview_off_all(CData $webview, int $event): void
    {
        $this->functions->saucer_webview_off_all($webview, $event);
    }

    public function saucer_webview_register_scheme(string $scheme): void
    {
        $this->functions->saucer_webview_register_scheme($scheme);
    }

    public function saucer_webview_native(CData $webview, int $idx, ?CData $result, ?CData $size): void
    {
        $this->functions->saucer_webview_native($webview, $idx, $result, $size);
    }

    /**
     * @throws \LogicException always, the library cannot be serialized
     */
    public function __serialize(): array
    {
        throw new \LogicException('Cannot serialize library');
    }

    /**
     * @throws \LogicException always, the library cannot be cloned
     */
    public function __clone()
    {
        throw new \LogicException('Cannot clone library');
    }
}

__halt_compiler();

/// Generic Build Functions

typedef enum BOSON_BACKEND
{
    BOSON_BACKEND_WEBVIEW2,
    BOSON_BACKEND_WEBKIT,
    BOSON_BACKEND_WEBKIT_GTK,
    BOSON_BACKEND_QT,
    BOSON_BACKEND_UNKNOWN = -1,

    BOSON_BACKEND_LAST = BOSON_BACKEND_QT,
} BOSON_BACKEND;

const char *boson_version(void);

const BOSON_BACKEND boson_get_backend(void);
const char *boson_get_backend_str(void);

const int boson_error_code_canceled(void);

/// Saucer Data Types

// .app
typedef struct saucer_screen saucer_screen;
typedef struct saucer_application saucer_application;
typedef struct saucer_application_options saucer_application_options;

typedef enum SAUCER_POLICY
{
    SAUCER_POLICY_ALLOW,
    SAUCER_POLICY_BLOCK,
} SAUCER_POLICY;

typedef enum SAUCER_APPLICATION_EVENT
{
    SAUCER_APPLICATION_EVENT_QUIT,
} SAUCER_APPLICATION_EVENT;

typedef SAUCER_POLICY (*saucer_application_event_quit)(saucer_application *, void *);

typedef void (*saucer_post_callback)(void *);
typedef void (*saucer_run_callback)(saucer_application *, void *);
typedef void (*saucer_finish_callback)(saucer_application *, void *);

// .stash
typedef struct saucer_stash saucer_stash;
typedef saucer_stash *(*saucer_stash_lazy_callback)(void *);

// .icon
typedef struct saucer_icon saucer_icon;

// .window
typedef struct saucer_window saucer_window;

typedef enum SAUCER_WINDOW_EDGE
{
    SAUCER_WINDOW_EDGE_TOP          = 1 << 0,
    SAUCER_WINDOW_EDGE_BOTTOM       = 1 << 1,
    SAUCER_WINDOW_EDGE_LEFT         = 1 << 2,
    SAUCER_WINDOW_EDGE_RIGHT        = 1 << 3,
    SAUCER_WINDOW_EDGE_BOTTOM_LEFT  = SAUCER_WINDOW_EDGE_BOTTOM | SAUCER_WINDOW_EDGE_LEFT,
    SAUCER_WINDOW_EDGE_BOTTOM_RIGHT = SAUCER_WINDOW_EDGE_BOTTOM | SAUCER_WINDOW_EDGE_RIGHT,
    SAUCER_WINDOW_EDGE_TOP_LEFT     = SAUCER_WINDOW_EDGE_TOP | SAUCER_WINDOW_EDGE_LEFT,
    SAUCER_WINDOW_EDGE_TOP_RIGHT    = SAUCER_WINDOW_EDGE_TOP | SAUCER_WINDOW_EDGE_RIGHT,
} SAUCER_WINDOW_EDGE;

typedef enum SAUCER_WINDOW_DECORATION
{
    SAUCER_WINDOW_DECORATION_NONE,
    SAUCER_WINDOW_DECORATION_PARTIAL,
    SAUCER_WINDOW_DECORATION_FULL,
} SAUCER_WINDOW_DECORATION;

typedef enum SAUCER_WINDOW_EVENT
{
    SAUCER_WINDOW_EVENT_DECORATED,
    SAUCER_WINDOW_EVENT_MAXIMIZE,
    SAUCER_WINDOW_EVENT_MINIMIZE,
    SAUCER_WINDOW_EVENT_CLOSED,
    SAUCER_WINDOW_EVENT_RESIZE,
    SAUCER_WINDOW_EVENT_FOCUS,
    SAUCER_WINDOW_EVENT_CLOSE,
} SAUCER_WINDOW_EVENT;

typedef void (*saucer_window_event_decorated)(saucer_window *, SAUCER_WINDOW_DECORATION, void *);
typedef void (*saucer_window_event_maximize)(saucer_window *, bool, void *);
typedef void (*saucer_window_event_minimize)(saucer_window *, bool, void *);
typedef void (*saucer_window_event_closed)(saucer_window *, void *);
typedef void (*saucer_window_event_resize)(saucer_window *, int, int, void *);
typedef void (*saucer_window_event_focus)(saucer_window *, bool, void *);
typedef SAUCER_POLICY (*saucer_window_event_close)(saucer_window *, void *);

// .url
typedef struct saucer_url saucer_url;

// .scheme
typedef struct saucer_scheme_executor saucer_scheme_executor;
typedef struct saucer_scheme_request saucer_scheme_request;
typedef struct saucer_scheme_response saucer_scheme_response;

typedef enum SAUCER_SCHEME_ERROR
{
    SAUCER_SCHEME_ERROR_NOT_FOUND = 404,
    SAUCER_SCHEME_ERROR_INVALID   = 400,
    SAUCER_SCHEME_ERROR_DENIED    = 401,
    SAUCER_SCHEME_ERROR_FAILED    = -1
} SAUCER_SCHEME_ERROR;

typedef void (*saucer_scheme_handler)(saucer_scheme_request *, saucer_scheme_executor *, void *);

// .permission
typedef struct saucer_permission_request saucer_permission_request;

typedef enum SAUCER_PERMISSION_TYPE
{
    SAUCER_PERMISSION_TYPE_UNKNOWN       = 0,
    SAUCER_PERMISSION_TYPE_AUDIO_MEDIA   = 1 << 0,
    SAUCER_PERMISSION_TYPE_VIDEO_MEDIA   = 1 << 1,
    SAUCER_PERMISSION_TYPE_DESKTOP_MEDIA = 1 << 2,
    SAUCER_PERMISSION_TYPE_MOUSE_LOCK    = 1 << 3,
    SAUCER_PERMISSION_TYPE_DEVICE_INFO   = 1 << 4,
    SAUCER_PERMISSION_TYPE_LOCATION      = 1 << 5,
    SAUCER_PERMISSION_TYPE_CLIPBOARD     = 1 << 6,
    SAUCER_PERMISSION_TYPE_NOTIFICATION  = 1 << 7,
} SAUCER_PERMISSION_TYPE;

// .navigation
typedef struct saucer_navigation saucer_navigation;

// .webview
typedef struct saucer_webview saucer_webview;
typedef struct saucer_webview_options saucer_webview_options;

typedef enum SAUCER_STATE
{
    SAUCER_STATE_STARTED,
    SAUCER_STATE_FINISHED,
} SAUCER_STATE;

typedef enum SAUCER_STATUS
{
    SAUCER_STATE_HANDLED,
    SAUCER_STATE_UNHANDLED,
} SAUCER_STATUS;

typedef enum SAUCER_SCRIPT_TIME
{
    SAUCER_SCRIPT_TIME_CREATION,
    SAUCER_SCRIPT_TIME_READY,
} SAUCER_SCRIPT_TIME;

typedef enum SAUCER_WEBVIEW_EVENT
{
    SAUCER_WEBVIEW_EVENT_PERMISSION,
    SAUCER_WEBVIEW_EVENT_FULLSCREEN,
    SAUCER_WEBVIEW_EVENT_DOM_READY,
    SAUCER_WEBVIEW_EVENT_NAVIGATED,
    SAUCER_WEBVIEW_EVENT_NAVIGATE,
    SAUCER_WEBVIEW_EVENT_MESSAGE,
    SAUCER_WEBVIEW_EVENT_REQUEST,
    SAUCER_WEBVIEW_EVENT_FAVICON,
    SAUCER_WEBVIEW_EVENT_TITLE,
    SAUCER_WEBVIEW_EVENT_LOAD,
} SAUCER_WEBVIEW_EVENT;

typedef SAUCER_STATUS (*saucer_webview_event_permission)(saucer_webview *, saucer_permission_request *, void *);
typedef SAUCER_POLICY (*saucer_webview_event_fullscreen)(saucer_webview *, bool, void *);
typedef void (*saucer_webview_event_dom_ready)(saucer_webview *, void *);
typedef void (*saucer_webview_event_navigated)(saucer_webview *, saucer_url *, void *);
typedef SAUCER_POLICY (*saucer_webview_event_navigate)(saucer_webview *, saucer_navigation *, void *);
typedef SAUCER_STATUS (*saucer_webview_event_message)(saucer_webview *, const uint8_t *, size_t, void *);
typedef void (*saucer_webview_event_request)(saucer_webview *, saucer_url *, void *);
typedef void (*saucer_webview_event_favicon)(saucer_webview *, saucer_icon *, void *);
typedef void (*saucer_webview_event_title)(saucer_webview *, const uint8_t *, size_t, void *);
typedef void (*saucer_webview_event_load)(saucer_webview *, SAUCER_STATE, void *);

// .loop
typedef struct saucer_loop saucer_loop;

// .desktop
typedef struct saucer_desktop saucer_desktop;
typedef struct saucer_picker_options saucer_picker_options;


/// Saucer Functions

// .app
void saucer_screen_free(saucer_screen *);

const char *saucer_screen_name(saucer_screen *);
void saucer_screen_size(saucer_screen *, int *w, int *h);
void saucer_screen_position(saucer_screen *, int *x, int *y);

void saucer_application_options_free(saucer_application_options *);
saucer_application_options *saucer_application_options_new(const char *id);

void saucer_application_options_set_argc(saucer_application_options *, int);
void saucer_application_options_set_argv(saucer_application_options *, char **);
void saucer_application_options_set_quit_on_last_window_closed(saucer_application_options *, bool);

void saucer_application_free(saucer_application *);
saucer_application *saucer_application_new(saucer_application_options *, int *error);

bool saucer_application_thread_safe(saucer_application *);
void saucer_application_screens(saucer_application *, saucer_screen **, size_t *size);

void saucer_application_post(saucer_application *, saucer_post_callback, void *userdata);

void saucer_application_quit(saucer_application *);
int saucer_application_run(saucer_application *, saucer_run_callback, saucer_finish_callback, void *userdata);

size_t saucer_application_on(saucer_application *, SAUCER_APPLICATION_EVENT, void *callback, bool clearable,
                             void *userdata);

void saucer_application_once(saucer_application *, SAUCER_APPLICATION_EVENT, void *callback, void *userdata);

void saucer_application_off(saucer_application *, SAUCER_APPLICATION_EVENT, size_t);
void saucer_application_off_all(saucer_application *, SAUCER_APPLICATION_EVENT);

void saucer_application_native(saucer_application *, size_t idx, void *result, size_t *size);

const char *saucer_version();

// .stash
const uint8_t *saucer_stash_data(saucer_stash *);
size_t saucer_stash_size(saucer_stash *);

void saucer_stash_free(saucer_stash *);
saucer_stash *saucer_stash_copy(saucer_stash *);

saucer_stash *saucer_stash_new_from(uint8_t *, size_t);
saucer_stash *saucer_stash_new_view(const uint8_t *, size_t);
saucer_stash *saucer_stash_new_lazy(saucer_stash_lazy_callback, void *userdata);

saucer_stash *saucer_stash_new_from_str(const char *);
saucer_stash *saucer_stash_new_view_str(const char *);

saucer_stash *saucer_stash_new_empty();

// .icon
bool saucer_icon_empty(saucer_icon *);
saucer_stash *saucer_icon_data(saucer_icon *);

void saucer_icon_save(saucer_icon *, const char *);

void saucer_icon_free(saucer_icon *);
saucer_icon *saucer_icon_copy(saucer_icon *);

saucer_icon *saucer_icon_new_from_file(const char *, int *error);
saucer_icon *saucer_icon_new_from_stash(saucer_stash *, int *error);

void saucer_icon_native(saucer_icon *, size_t, void *, size_t *);

// .window
void saucer_window_free(saucer_window *);
saucer_window *saucer_window_new(saucer_application *, int *error);

bool saucer_window_visible(saucer_window *);
bool saucer_window_focused(saucer_window *);

bool saucer_window_minimized(saucer_window *);
bool saucer_window_maximized(saucer_window *);
bool saucer_window_resizable(saucer_window *);

bool saucer_window_fullscreen(saucer_window *);

bool saucer_window_always_on_top(saucer_window *);
bool saucer_window_click_through(saucer_window *);

void saucer_window_title(saucer_window *, char *, size_t *);

void saucer_window_background(saucer_window *, uint8_t *r, uint8_t *g, uint8_t *b, uint8_t *a);
int saucer_window_decorations(saucer_window *);

void saucer_window_size(saucer_window *, int *w, int *h);
void saucer_window_max_size(saucer_window *, int *w, int *h);
void saucer_window_min_size(saucer_window *, int *w, int *h);

void saucer_window_position(saucer_window *, int *x, int *y);
saucer_screen *saucer_window_screen(saucer_window *);

void saucer_window_hide(saucer_window *);
void saucer_window_show(saucer_window *);
void saucer_window_close(saucer_window *);

void saucer_window_focus(saucer_window *);

void saucer_window_start_drag(saucer_window *);
void saucer_window_start_resize(saucer_window *, SAUCER_WINDOW_EDGE);

void saucer_window_set_minimized(saucer_window *, bool);
void saucer_window_set_maximized(saucer_window *, bool);
void saucer_window_set_resizable(saucer_window *, bool);

void saucer_window_set_fullscreen(saucer_window *, bool);

void saucer_window_set_always_on_top(saucer_window *, bool);
void saucer_window_set_click_through(saucer_window *, bool);

void saucer_window_set_icon(saucer_window *, saucer_icon *);
void saucer_window_set_title(saucer_window *, const char *);

void saucer_window_set_background(saucer_window *, uint8_t r, uint8_t g, uint8_t b, uint8_t a);
void saucer_window_set_decorations(saucer_window *, SAUCER_WINDOW_DECORATION);

void saucer_window_set_size(saucer_window *, int w, int h);
void saucer_window_set_max_size(saucer_window *, int w, int h);
void saucer_window_set_min_size(saucer_window *, int w, int h);

void saucer_window_set_position(saucer_window *, int x, int y);

size_t saucer_window_on(saucer_window *, SAUCER_WINDOW_EVENT, void *callback, bool clearable, void *userdata);

void saucer_window_once(saucer_window *, SAUCER_WINDOW_EVENT, void *callback, void *userdata);

void saucer_window_off(saucer_window *, SAUCER_WINDOW_EVENT, size_t);
void saucer_window_off_all(saucer_window *, SAUCER_WINDOW_EVENT);

void saucer_window_native(saucer_window *, size_t, void *, size_t *);

// .url
void saucer_url_free(saucer_url *);
saucer_url *saucer_url_copy(saucer_url *);

saucer_url *saucer_url_new_parse(const char *, int *error);
saucer_url *saucer_url_new_from(const char *, int *error);
saucer_url *saucer_url_new_opts(const char *scheme, const char *host, size_t *port, const char *path);

void saucer_url_string(saucer_url *, char *, size_t *);

void saucer_url_path(saucer_url *, char *, size_t *);
void saucer_url_scheme(saucer_url *, char *, size_t *);

void saucer_url_host(saucer_url *, char *, size_t *);
bool saucer_url_port(saucer_url *, size_t *);

void saucer_url_user(saucer_url *, char *, size_t *);
void saucer_url_password(saucer_url *, char *, size_t *);

void saucer_url_native(saucer_url *, size_t, void *, size_t *);

// .scheme
void saucer_scheme_response_free(saucer_scheme_response *);
saucer_scheme_response *saucer_scheme_response_new(saucer_stash *, const char *mime);

void saucer_scheme_response_append_header(saucer_scheme_response *, const char *, const char *);
void saucer_scheme_response_set_status(saucer_scheme_response *, int);

void saucer_scheme_request_free(saucer_scheme_request *);
saucer_scheme_request *saucer_scheme_request_copy(saucer_scheme_request *);

saucer_url *saucer_scheme_request_url(saucer_scheme_request *);
void saucer_scheme_request_method(saucer_scheme_request *, char *, size_t *);

saucer_stash *saucer_scheme_request_content(saucer_scheme_request *);
void saucer_scheme_request_headers(saucer_scheme_request *, char *, size_t *);

void saucer_scheme_executor_free(saucer_scheme_executor *);
saucer_scheme_executor *saucer_scheme_executor_copy(saucer_scheme_executor *);

void saucer_scheme_executor_reject(saucer_scheme_executor *, SAUCER_SCHEME_ERROR);
void saucer_scheme_executor_accept(saucer_scheme_executor *, saucer_scheme_response *);

// .permission
void saucer_permission_request_free(saucer_permission_request *);
saucer_permission_request *saucer_permission_request_copy(saucer_permission_request *);

saucer_url *saucer_permission_request_url(saucer_permission_request *);
SAUCER_PERMISSION_TYPE saucer_permission_request_type(saucer_permission_request *);

void saucer_permission_request_accept(saucer_permission_request *, bool);

void saucer_permission_request_native(saucer_permission_request *, size_t, void *, size_t *);

// .navigation
saucer_url *saucer_navigation_url(saucer_navigation *);
bool saucer_navigation_new_window(saucer_navigation *);
bool saucer_navigation_redirection(saucer_navigation *);
bool saucer_navigation_user_initiated(saucer_navigation *);

// .webview
void saucer_webview_options_free(saucer_webview_options *);
saucer_webview_options *saucer_webview_options_new(saucer_window *);

void saucer_webview_options_set_attributes(saucer_webview_options *, bool);
void saucer_webview_options_set_persistent_cookies(saucer_webview_options *, bool);
void saucer_webview_options_set_hardware_acceleration(saucer_webview_options *, bool);

void saucer_webview_options_set_storage_path(saucer_webview_options *, const char *);
void saucer_webview_options_set_user_agent(saucer_webview_options *, const char *);
void saucer_webview_options_append_browser_flag(saucer_webview_options *, const char *);

void saucer_webview_free(saucer_webview *);
saucer_webview *saucer_webview_new(saucer_webview_options *, int *error);

saucer_url *saucer_webview_url(saucer_webview *);

saucer_icon *saucer_webview_favicon(saucer_webview *);
void saucer_webview_page_title(saucer_webview *, char *, size_t *);

bool saucer_webview_dev_tools(saucer_webview *);
bool saucer_webview_context_menu(saucer_webview *);

bool saucer_webview_force_dark(saucer_webview *);
void saucer_webview_background(saucer_webview *, uint8_t *r, uint8_t *g, uint8_t *b, uint8_t *a);

void saucer_webview_bounds(saucer_webview *, int *x, int *y, int *w, int *h);

void saucer_webview_set_url(saucer_webview *, saucer_url *);
void saucer_webview_set_url_str(saucer_webview *, const char *);

void saucer_webview_set_html(saucer_webview *, const char *);

void saucer_webview_set_dev_tools(saucer_webview *, bool);
void saucer_webview_set_context_menu(saucer_webview *, bool);

void saucer_webview_set_force_dark(saucer_webview *, bool);
void saucer_webview_set_background(saucer_webview *, uint8_t r, uint8_t g, uint8_t b, uint8_t a);

void saucer_webview_reset_bounds(saucer_webview *);
void saucer_webview_set_bounds(saucer_webview *, int x, int y, int w, int h);

void saucer_webview_back(saucer_webview *);
void saucer_webview_forward(saucer_webview *);

void saucer_webview_reload(saucer_webview *);

void saucer_webview_serve(saucer_webview *, const char *);
void saucer_webview_embed(saucer_webview *, const char *path, saucer_stash *content, const char *mime);

void saucer_webview_unembed_all(saucer_webview *);
void saucer_webview_unembed(saucer_webview *, const char *);

void saucer_webview_execute(saucer_webview *, const char *);
size_t saucer_webview_inject(saucer_webview *, const char *code, SAUCER_SCRIPT_TIME run_at, bool no_frames,
                             bool clearable);

void saucer_webview_uninject_all(saucer_webview *);
void saucer_webview_uninject(saucer_webview *, size_t);

void saucer_webview_handle_scheme(saucer_webview *, const char *, saucer_scheme_handler, void *userdata);
void saucer_webview_remove_scheme(saucer_webview *, const char *);

size_t saucer_webview_on(saucer_webview *, SAUCER_WEBVIEW_EVENT, void *callback, bool clearable, void *userdata);

void saucer_webview_once(saucer_webview *, SAUCER_WEBVIEW_EVENT, void *callback, void *userdata);

void saucer_webview_off(saucer_webview *, SAUCER_WEBVIEW_EVENT, size_t);
void saucer_webview_off_all(saucer_webview *, SAUCER_WEBVIEW_EVENT);

void saucer_webview_register_scheme(const char *);

void saucer_webview_native(saucer_webview *, size_t, void *, size_t *);

// .loop
void saucer_loop_free(saucer_loop *);
saucer_loop *saucer_loop_new(saucer_application *);

void saucer_loop_run(saucer_loop *);
void saucer_loop_iteration(saucer_loop *);

void saucer_loop_quit(saucer_loop *);

// .desktop
saucer_picker_options *saucer_picker_options_new();
void saucer_picker_options_free(saucer_picker_options *);
void saucer_picker_options_set_initial(saucer_picker_options *, const char *);
void saucer_picker_options_set_filters(saucer_picker_options *, const char *, size_t);

void saucer_desktop_free(saucer_desktop *);
saucer_desktop *saucer_desktop_new(saucer_application *);

void saucer_desktop_mouse_position(saucer_desktop *, int *x, int *y);

void saucer_picker_pick_file(saucer_desktop *, saucer_picker_options *, char *, size_t *, int *error);
void saucer_picker_pick_folder(saucer_desktop *, saucer_picker_options *, char *, size_t *, int *error);
void saucer_picker_pick_files(saucer_desktop *, saucer_picker_options *, char *, size_t *, int *error);
void saucer_picker_save(saucer_desktop *, saucer_picker_options *, char *, size_t *, int *error);

void saucer_desktop_open(saucer_desktop *, const char *);
