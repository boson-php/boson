<?php

declare(strict_types=1);

namespace Boson\WebView\Api\LifecycleEvents;

use Boson\Component\Http\Request;
use Boson\Component\Saucer\Policy;
use Boson\Component\Saucer\State;
use Boson\Component\Saucer\Status;
use Boson\Component\Saucer\WebViewEvent as Event;
use Boson\Dispatcher\EventListener;
use Boson\Internal\BufferedStringReader;
use Boson\Internal\WebView\CSaucerWebViewEventsStruct;
use Boson\WebView\Api\LoadedWebViewExtension;
use Boson\WebView\Event\WebViewDomReady;
use Boson\WebView\Event\WebViewFaviconChanged;
use Boson\WebView\Event\WebViewFaviconChanging;
use Boson\WebView\Event\WebViewMessageReceived;
use Boson\WebView\Event\WebViewNavigated;
use Boson\WebView\Event\WebViewNavigating;
use Boson\WebView\Event\WebViewTitleChanged;
use Boson\WebView\Event\WebViewTitleChanging;
use Boson\WebView\WebView;
use Boson\WebView\WebViewState;
use FFI\CData;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\WebView
 */
final class LifecycleEventsListener extends LoadedWebViewExtension
{
    /**
     * @var non-empty-string
     */
    private const string WEBVIEW_HANDLER_STRUCT = <<<'CDATA'
        struct {
            void (*onDomReady)(saucer_webview *, void *);
            void (*onNavigated)(saucer_webview *, saucer_url *, void *);
            SAUCER_POLICY (*onNavigating)(saucer_webview *, saucer_navigation *, void *);
            void (*onFaviconChanged)(saucer_webview *, saucer_icon *, void *);
            void (*onTitleChanged)(saucer_webview *, const uint8_t *, size_t, void *);
            void (*onLoad)(saucer_webview *, SAUCER_STATE, void *);
            SAUCER_STATUS (*onMessageReceived)(saucer_webview *, const uint8_t *, size_t, void *);
        }
        CDATA;

    /**
     * Contains managed struct with event handlers.
     *
     * @phpstan-var CSaucerWebViewEventsStruct
     */
    private readonly CData $handlers;

    private readonly \ReflectionProperty $state;

    private readonly BufferedStringReader $strings;

    public function __construct(
        WebView $webview,
        EventListener $listener,
    ) {
        parent::__construct($webview, $listener);

        $this->state = new \ReflectionProperty($this->webview, 'state');
        $this->strings = new BufferedStringReader($this->app->saucer);

        $this->handlers = $this->createEventHandlers();

        $this->listenEvents();
    }

    private function changeState(WebViewState $state): void
    {
        $this->state->setRawValue($this->webview, $state);
    }

    private function createEventHandlers(): CData
    {
        $struct = $this->app->saucer->new(self::WEBVIEW_HANDLER_STRUCT);

        $struct->onDomReady = $this->onSafeDomReady(...);
        $struct->onNavigated = $this->onSafeNavigated(...);
        $struct->onNavigating = $this->onSafeNavigating(...);
        $struct->onFaviconChanged = $this->onSafeFaviconChanged(...);
        $struct->onTitleChanged = $this->onSafeTitleChanged(...);
        $struct->onLoad = $this->onLoad(...);
        $struct->onMessageReceived = $this->onSafeMessageReceived(...);

        return $struct;
    }

    private function listenEvents(): void
    {
        /** @phpstan-var CSaucerWebViewEventsStruct $ctx */
        $ctx = $this->handlers;

        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_DOM_READY, $ctx->onDomReady);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_NAVIGATED, $ctx->onNavigated);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_NAVIGATE, $ctx->onNavigating);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_FAVICON, $ctx->onFaviconChanged);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_TITLE, $ctx->onTitleChanged);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_LOAD, $ctx->onLoad);
        $this->listenEvent(Event::SAUCER_WEBVIEW_EVENT_MESSAGE, $ctx->onMessageReceived);
    }

    /**
     * @param Event::SAUCER_WEBVIEW_EVENT_* $event
     */
    private function listenEvent(int $event, CData $callback): void
    {
        $this->app->saucer->saucer_webview_on(
            webview: $this->ptr,
            event: $event,
            callback: $callback,
            clearable: false,
            data: null,
        );
    }

    /**
     * The string passed by the library is not NUL-terminated,
     * so it must be read by its size.
     *
     * @param int<0, max> $size
     */
    private function readString(?CData $string, int $size): string
    {
        if ($string === null || $size === 0) {
            return '';
        }

        return \FFI::string($string, $size);
    }

    /**
     * @return Status::SAUCER_STATE_*
     */
    private function onMessageReceived(string $message): int
    {
        $this->dispatch($event = new WebViewMessageReceived(
            subject: $this->webview,
            message: $message,
        ));

        if ($event->isPropagationStopped) {
            return Status::SAUCER_STATE_HANDLED;
        }

        return Status::SAUCER_STATE_UNHANDLED;
    }

    /**
     * @param int<0, max> $size
     *
     * @return Status::SAUCER_STATE_*
     */
    private function onSafeMessageReceived(CData $_, ?CData $message, int $size): int
    {
        try {
            return $this->onMessageReceived($this->readString($message, $size));
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }

        return Status::SAUCER_STATE_HANDLED;
    }

    private function onDomReady(): void
    {
        $this->changeState(WebViewState::Ready);

        $this->dispatch(new WebViewDomReady(
            subject: $this->webview,
        ));
    }

    private function onSafeDomReady(CData $_): void
    {
        try {
            $this->onDomReady();
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }
    }

    /**
     * The URL belongs to the library and is released by it
     * right after the callback returns.
     */
    private function onNavigated(CData $url): void
    {
        $this->dispatch(new WebViewNavigated(
            subject: $this->webview,
            url: Request::castUrl($this->strings->readUrl($url)),
        ));
    }

    private function onSafeNavigated(CData $_, CData $url): void
    {
        try {
            $this->onNavigated($url);
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }
    }

    /**
     * The navigation belongs to the library and is released by it
     * right after the callback returns, while its URL is a copy
     * which must be released explicitly.
     *
     * @return Policy::SAUCER_POLICY_*
     */
    private function onNavigating(CData $navigation): int
    {
        $this->changeState(WebViewState::Navigating);

        $url = $this->app->saucer->saucer_navigation_url($navigation);

        try {
            $isAllowed = $this->intent(new WebViewNavigating(
                subject: $this->webview,
                url: Request::castUrl($this->strings->readUrl($url)),
                isNewWindow: $this->app->saucer->saucer_navigation_new_window($navigation),
                isRedirection: $this->app->saucer->saucer_navigation_redirection($navigation),
                isUserInitiated: $this->app->saucer->saucer_navigation_user_initiated($navigation),
            ));
        } finally {
            $this->app->saucer->saucer_url_free($url);
        }

        if ($isAllowed) {
            return Policy::SAUCER_POLICY_ALLOW;
        }

        return Policy::SAUCER_POLICY_BLOCK;
    }

    /**
     * @return Policy::SAUCER_POLICY_*
     */
    private function onSafeNavigating(CData $_, CData $navigation): int
    {
        try {
            return $this->onNavigating($navigation);
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }

        return Policy::SAUCER_POLICY_BLOCK;
    }

    /**
     * The icon belongs to the library and is released by it
     * right after the callback returns.
     */
    private function onFaviconChanged(CData $icon): void
    {
        if (!$this->intent(new WebViewFaviconChanging($this->webview))) {
            return;
        }

        $this->app->saucer->saucer_window_set_icon($this->window->id->ptr, $icon);

        $this->dispatch(new WebViewFaviconChanged($this->webview));
    }

    private function onSafeFaviconChanged(CData $_, CData $icon): void
    {
        try {
            $this->onFaviconChanged($icon);
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }
    }

    private function onTitleChanged(string $title): void
    {
        if (!$this->intent(new WebViewTitleChanging($this->webview, $title))) {
            return;
        }

        $this->app->saucer->saucer_window_set_title($this->window->id->ptr, $title);
        $this->dispatch(new WebViewTitleChanged($this->webview, $title));
    }

    /**
     * @param int<0, max> $size
     */
    private function onSafeTitleChanged(CData $_, ?CData $title, int $size): void
    {
        try {
            $this->onTitleChanged($this->readString($title, $size));
        } catch (\Throwable $e) {
            $this->app->poller->throw($e);
        }
    }

    /**
     * @param State::SAUCER_STATE_* $state
     */
    private function onLoad(CData $_, int $state): void
    {
        if ($state === State::SAUCER_STATE_STARTED) {
            $this->changeState(WebViewState::Loading);

            return;
        }

        $this->changeState(WebViewState::Ready);
    }
}
