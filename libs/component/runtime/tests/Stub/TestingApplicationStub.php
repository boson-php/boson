<?php

declare(strict_types=1);

namespace Boson\Tests\Stub;

use Boson\Application;
use Boson\Component\Saucer\SaucerTestingStub;
use Boson\Shared\Marker\BlockingOperation;
use Boson\WebView\Api\LifecycleEvents\LifecycleEventsListener;
use Boson\Window\Internal\SaucerWindowEventHandler;
use FFI\CData;

/**
 * @api
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Tests
 */
class TestingApplicationStub extends Application
{
    /**
     * Functions, which create a native struct and return the pointer to it.
     *
     * @var list<non-empty-string>
     */
    private const array CONSTRUCTORS = [
        'saucer_application_options_new',
        'saucer_application_new',
        'saucer_loop_new',
        'saucer_window_new',
        'saucer_webview_options_new',
        'saucer_webview_new',
        'saucer_desktop_new',
    ];

    /**
     * Functions, which return nothing.
     *
     * @var list<non-empty-string>
     */
    private const array PROCEDURES = [
        'saucer_application_options_set_quit_on_last_window_closed',
        'saucer_application_options_free',
        'saucer_application_quit',

        'saucer_loop_iteration',

        'saucer_window_set_size',
        'saucer_window_set_decorations',
        'saucer_window_show',
        'saucer_window_free',

        'saucer_webview_options_set_persistent_cookies',
        'saucer_webview_options_append_browser_flag',
        'saucer_webview_options_free',

        'saucer_webview_set_context_menu',
        'saucer_webview_set_dev_tools',
        'saucer_webview_background',
        'saucer_webview_set_background',
        'saucer_webview_set_force_dark',
        'saucer_webview_free',

        'saucer_desktop_free',
    ];

    /**
     * Functions, which return an identifier of the registered item.
     *
     * @var list<non-empty-string>
     */
    private const array REGISTRARS = [
        'saucer_window_on',
        'saucer_webview_on',
        'saucer_webview_inject',
    ];

    #[\Override]
    protected function createLibSaucer(?string $library): SaucerTestingStub
    {
        $stub = new SaucerTestingStub();

        $stub->addDefaultMethod('cast', static fn(string $t, CData $ptr): CData => $ptr);
        $stub->addDefaultMethod('new', $this->createStruct(...));

        foreach (self::CONSTRUCTORS as $function) {
            $stub->addDefaultMethod($function, fn(): CData => $this->createStruct('int64_t'));
        }

        foreach (self::PROCEDURES as $function) {
            $stub->addDefaultMethod($function);
        }

        foreach (self::REGISTRARS as $function) {
            $stub->addDefaultMethod($function, static fn(): int => 0);
        }

        $stub->addDefaultMethod('saucer_webview_force_dark', static fn(): bool => false);

        return $stub;
    }

    #[\Override]
    #[BlockingOperation]
    public function run(): void
    {
        $this->poller->defer(function () {
            $this->quit();
        });

        parent::run();
    }

    /**
     * @param non-empty-string $type
     */
    protected function createStruct(string $type): CData
    {
        return match (true) {
            $this->isWebViewEventsStruct($type) => \FFI::cdef(<<<'C'
                    typedef void* saucer_webview;
                    typedef void* saucer_url;
                    typedef void* saucer_navigation;
                    typedef void* saucer_icon;

                    typedef int32_t SAUCER_POLICY;
                    typedef int32_t SAUCER_STATE;
                    typedef int32_t SAUCER_STATUS;
                    C)
                ->new($type),
            $this->isWindowEventsStruct($type) => \FFI::cdef(<<<'C'
                    typedef void* saucer_window;

                    typedef int32_t SAUCER_POLICY;
                    typedef int32_t SAUCER_WINDOW_DECORATION;
                    C)
                ->new($type),
            default => \FFI::cdef()
                ->new('int64_t'),
        };
    }

    private function isWebViewEventsStruct(string $type): bool
    {
        return new \ReflectionClassConstant(LifecycleEventsListener::class, 'WEBVIEW_HANDLER_STRUCT')
            ->getValue() === $type;
    }

    private function isWindowEventsStruct(string $type): bool
    {
        return new \ReflectionClassConstant(SaucerWindowEventHandler::class, 'WINDOW_HANDLER_STRUCT')
                ->getValue() === $type;
    }
}
