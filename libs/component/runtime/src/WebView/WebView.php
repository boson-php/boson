<?php

declare(strict_types=1);

namespace Boson\WebView;

use Boson\Component\Http\Request;
use Boson\Component\Saucer\SaucerInterface;
use Boson\Contracts\EventListener\EventListenerInterface;
use Boson\Contracts\Id\IdentifiableInterface;
use Boson\Contracts\Uri\UriInterface;
use Boson\Dispatcher\DelegateEventListener;
use Boson\Dispatcher\EventListener;
use Boson\Dispatcher\EventListenerProvider;
use Boson\Extension\Exception\ExtensionNotFoundException;
use Boson\Extension\Registry;
use Boson\Internal\BufferedStringReader;
use Boson\Shared\Marker\BlockingOperation;
use Boson\Shared\Marker\RequiresDealloc;
use Boson\WebView\Api\Bindings\BindingsApi;
use Boson\WebView\Api\Bindings\BindingsApiInterface;
use Boson\WebView\Api\Bindings\Exception\FunctionAlreadyDefinedException;
use Boson\WebView\Api\Data\DataRetriever;
use Boson\WebView\Api\Data\DataRetrieverInterface;
use Boson\WebView\Api\Scripts\ScriptsApi;
use Boson\WebView\Api\Scripts\ScriptsApiInterface;
use Boson\WebView\Api\WebComponents\Exception\ComponentAlreadyDefinedException;
use Boson\WebView\Api\WebComponents\Exception\WebComponentsApiException;
use Boson\WebView\Api\WebComponents\WebComponentsApiInterface;
use Boson\WebView\Exception\WebViewCreationException;
use Boson\WebView\WebViewCreateInfo\FlagsListFormatter;
use Boson\Window\Window;
use Boson\Window\WindowDecoration;
use FFI\CData;
use JetBrains\PhpStorm\Language;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * @template-implements IdentifiableInterface<WebViewId>
 */
#[\AllowDynamicProperties]
final class WebView implements
    IdentifiableInterface,
    EventListenerInterface,
    ContainerInterface
{
    use EventListenerProvider;

    /**
     * The webview identifier.
     *
     * In terms of implementation, it is equals to
     * the {@see WindowId} Window's ID.
     *
     * @api
     */
    public readonly WebViewId $id;

    /**
     * Contains webview URI instance.
     *
     * @api
     */
    public UriInterface $url {
        /**
         * Gets current webview URI instance.
         *
         * ```
         * echo $webview->url; // http://example.com
         * ```
         */
        get {
            $url = $this->saucer->saucer_webview_url($this->id->ptr);

            try {
                return Request::castUrl(new BufferedStringReader($this->saucer)->readUrl($url));
            } finally {
                $this->saucer->saucer_url_free($url);
            }
        }
        /**
         * Updates URI of the webview.
         *
         * This can also be considered as navigation to a specific web page.
         *
         * ```
         * $webview->url = 'http://example.com';
         * ```
         */
        set(\Stringable|string $value) {
            $this->saucer->saucer_webview_set_url_str($this->id->ptr, (string) $value);
        }
    }

    /**
     * Load HTML content into the WebView.
     *
     * @api
     */
    public string $html {
        set(#[Language('HTML')] \Stringable|string $html) {
            $base64 = \base64_encode((string) $html);

            $this->url = \sprintf('data:text/html;base64,%s', $base64);
        }
    }

    /**
     * Gets webview status.
     *
     * @api
     */
    public private(set) WebViewState $state = WebViewState::Loading;

    /**
     * WebView-aware event listener & dispatcher.
     */
    private readonly EventListener $listener;

    /**
     * List of webview extensions.
     *
     * @var Registry<WebView>
     */
    private readonly Registry $extensions;

    /**
     * @internal Please do not use the constructor directly. There is a
     *           corresponding {@see WindowFactoryInterface::create()} method
     *           for creating new windows with single webview child instance,
     *           which ensures safe creation.
     *           ```
     *           $app = new Application();
     *
     *           // Should be used instead of calling the constructor
     *           $window = $app->windows->create();
     *
     *           // Access to webview child instance
     *           $webview = $window->webview;
     *           ```
     */
    public function __construct(
        /**
         * Contains shared WebView API library.
         */
        private readonly SaucerInterface $saucer,
        /**
         * Gets parent application window instance to which
         * this webview instance belongs.
         */
        public readonly Window $window,
        /**
         * Gets information DTO about the webview with which it was created.
         */
        public readonly WebViewCreateInfo $info,
        EventDispatcherInterface $dispatcher,
    ) {
        // Initialization WebView's fields and properties
        $this->id = self::createWebViewId($saucer, $this->window, $this->info);
        $this->listener = self::createEventListener($dispatcher);

        // Initialization of WebView's API
        $this->extensions = new Registry($this, $this->listener, $info->extensions);
        foreach ($this->extensions->boot() as $property => $extension) {
            // Direct access to dynamic property is 5+ times
            // faster than magic `__get` call.
            $this->__set($property, $extension);
        }

        // Register WebView's subsystems
    }

    /**
     * @template TArgService of object
     *
     * @param class-string<TArgService>|string $id
     *
     * @return ($id is class-string<TArgService> ? TArgService : object)
     * @throws ExtensionNotFoundException
     */
    public function get(string $id): object
    {
        return $this->extensions->get($id);
    }

    public function has(string $id): bool
    {
        return $this->extensions->has($id);
    }

    /**
     * Creates new webview ID and internal handle
     *
     * @throws WebViewCreationException in case of the native
     *         webview cannot be created
     */
    private static function createWebViewId(SaucerInterface $api, Window $window, WebViewCreateInfo $info): WebViewId
    {
        return WebViewId::fromHandle(
            api: $api,
            handle: self::createWebViewPointer($api, $window, $info),
        );
    }

    /**
     * @throws WebViewCreationException in case of the native
     *         webview cannot be created
     */
    #[RequiresDealloc]
    private static function createWebViewPointer(SaucerInterface $api, Window $window, WebViewCreateInfo $info): CData
    {
        // Enable dev tools in case of the corresponding value was passed
        // explicitly to the create info options or debug mode was enabled.
        $isDevToolsEnabled = $info->devTools ?? $window->app->isDebug;

        // Enable context menu in case of the corresponding value was passed
        // explicitly to the create info options or debug mode was enabled.
        $isContextMenuEnabled = $info->contextMenu ?? $window->app->isDebug;

        $options = self::createWebViewOptionsPointer($api, $window, $info);

        if ($isDevToolsEnabled) {
            /**
             * Force disable unnecessary XSS warnings in dev tools
             *
             * @link https://developer.chrome.com/blog/self-xss#can_you_disable_it_for_test_automation
             */
            $api->saucer_webview_options_append_browser_flag(
                $options,
                '--unsafely-disable-devtools-self-xss-warnings',
            );
        }

        $error = $api->new('int');

        try {
            $handle = $api->saucer_webview_new($options, \FFI::addr($error));
        } finally {
            $api->saucer_webview_options_free($options);
        }

        if ($handle === null) {
            /** @var int $code */
            $code = $error->cdata;

            throw WebViewCreationException::becauseNativeErrorOccurred($code);
        }

        if ($window->info->decoration === WindowDecoration::DarkMode) {
            $api->saucer_webview_set_force_dark($handle, true);
        }

        $api->saucer_webview_set_context_menu($handle, $isContextMenuEnabled);
        $api->saucer_webview_set_dev_tools($handle, $isDevToolsEnabled);

        return $handle;
    }

    #[RequiresDealloc]
    private static function createWebViewOptionsPointer(SaucerInterface $api, Window $window, WebViewCreateInfo $info): CData
    {
        $options = $api->saucer_webview_options_new($window->id->ptr);

        // Hardware acceleration is enabled by default.
        if ($window->info->enableHardwareAcceleration === false) {
            $api->saucer_webview_options_set_hardware_acceleration($options, false);
        }

        // The "persistent cookies" feature uses storage value.
        // If this functionality is not required,
        // then storage can be omitted.
        if ($info->storage === false) {
            $api->saucer_webview_options_set_persistent_cookies($options, false);
        }

        if ($info->storage !== false) {
            $api->saucer_webview_options_set_storage_path($options, $info->storage);
        }

        // Specify additional flags using the formatter.
        foreach (FlagsListFormatter::format($info->flags) as $value) {
            $api->saucer_webview_options_append_browser_flag($options, $value);
        }

        // Define the "user-agent" header if it is specified.
        if ($info->userAgent !== null) {
            $api->saucer_webview_options_set_user_agent($options, $info->userAgent);
        }

        return $options;
    }

    /**
     * Creates local (webview-aware) event listener
     * based on the provided dispatcher.
     */
    private static function createEventListener(EventDispatcherInterface $dispatcher): EventListener
    {
        return new DelegateEventListener($dispatcher);
    }

    /**
     * Binds a PHP callback to a new global JavaScript function.
     *
     * Note: This is facade method of the {@see BindingsApi::bind()},
     *       that provides by the {@see $bindings} field. This means that
     *       calling `$webview->functions->bind(...)` should have the same effect.
     *
     * @api
     *
     * @param non-empty-string $function
     *
     * @throws FunctionAlreadyDefinedException in case of function binding error
     *
     * @deprecated please use `$webview->bindings->bind()` instead
     *
     * @uses BindingsApiInterface::bind() WebView Functions API
     */
    public function bind(string $function, \Closure $callback): void
    {
        /** @phpstan-ignore-next-line : Allow dynamic property access */
        $this->bindings->bind($function, $callback);
    }

    /**
     * Evaluates arbitrary JavaScript code.
     *
     * Note: This is facade method of the {@see ScriptsApi::eval()},
     *       that provides by the {@see $scripts} field. This means that
     *       calling `$webview->scripts->eval(...)` should have the same effect.
     *
     * @api
     *
     * @param string $code A JavaScript code for execution
     *
     * @deprecated please use `$webview->scripts->eval()` instead
     *
     * @uses ScriptsApiInterface::eval() WebView Scripts API
     */
    public function eval(#[Language('JavaScript')] string $code): void
    {
        /** @phpstan-ignore-next-line : Allow dynamic property access */
        $this->scripts->eval($code);
    }

    /**
     * Requests arbitrary data from webview using JavaScript code.
     *
     * Note: This is facade method of the {@see DataRetriever::get()},
     *       that provides by the {@see $data} field. This means that
     *       calling `$webview->requests->send(...)` should have the same effect.
     *
     * @api
     *
     * @param string $code A JavaScript code for execution
     *
     * @deprecated please use `$webview->data->get()` instead
     *
     * @uses DataRetrieverInterface::get() WebView Requests API
     */
    #[BlockingOperation]
    public function data(#[Language('JavaScript')] string $code, ?float $timeout = null): mixed
    {
        /** @phpstan-ignore-next-line : Allow dynamic property access */
        return $this->data->get($code, $timeout);
    }

    /**
     * Registers a new component with the given tag name and component class.
     *
     * @api
     *
     * @param non-empty-string $name The component name (tag)
     * @param class-string $component The fully qualified class name of the component
     *
     * @throws ComponentAlreadyDefinedException if a component with the given name is already registered
     * @throws WebComponentsApiException if any other registration error occurs
     *
     * @deprecated please use `$webview->components->add()` instead
     *
     * @uses WebComponentsApiInterface::add() WebView Web Components API
     */
    public function defineComponent(string $name, string $component): void
    {
        /** @phpstan-ignore-next-line : Allow dynamic property access */
        $this->components->add($name, $component);
    }

    /**
     * Go forward using current history.
     *
     * @api
     */
    public function forward(): void
    {
        $this->saucer->saucer_webview_forward($this->id->ptr);
    }

    /**
     * Go back using current history.
     *
     * @api
     */
    public function back(): void
    {
        $this->saucer->saucer_webview_back($this->id->ptr);
    }

    /**
     * Reload current layout.
     *
     * @api
     */
    public function reload(): void
    {
        $this->saucer->saucer_webview_reload($this->id->ptr);
    }

    public function __get(string $name): object
    {
        return $this->extensions->get($name);
    }

    public function __isset(string $name): bool
    {
        return $this->extensions->has($name);
    }

    public function __set(string $name, mixed $value): void
    {
        $context = \debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['class'] ?? null;

        if ($context !== self::class) {
            throw new \Error(\sprintf('Cannot create dynamic property %s::$%s', static::class, $name));
        }

        /** @phpstan-ignore property.dynamicName */
        $this->$name = $value;
    }
}
