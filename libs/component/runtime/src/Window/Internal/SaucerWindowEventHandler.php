<?php

declare(strict_types=1);

namespace Boson\Window\Internal;

use Boson\Component\Saucer\Policy;
use Boson\Component\Saucer\SaucerInterface;
use Boson\Component\Saucer\WindowDecoration;
use Boson\Component\Saucer\WindowEvent;
use Boson\Internal\Window\CSaucerWindowEventsStruct;
use Boson\Window\Event\WindowClosed;
use Boson\Window\Event\WindowClosing;
use Boson\Window\Event\WindowDecorated;
use Boson\Window\Event\WindowFocused;
use Boson\Window\Event\WindowMaximized;
use Boson\Window\Event\WindowMinimized;
use Boson\Window\Event\WindowResized;
use Boson\Window\Window;
use FFI\CData;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Window
 */
final readonly class SaucerWindowEventHandler
{
    /**
     * @var non-empty-string
     */
    private const string WINDOW_HANDLER_STRUCT = <<<'CDATA'
        struct {
            void (*onDecorated)(saucer_window *, SAUCER_WINDOW_DECORATION decoration, void *);
            void (*onMaximize)(saucer_window *, bool state, void *);
            void (*onMinimize)(saucer_window *, bool state, void *);
            SAUCER_POLICY (*onClosing)(saucer_window *, void *);
            void (*onClosed)(saucer_window *, void *);
            void (*onResize)(saucer_window *, int width, int height, void *);
            void (*onFocus)(saucer_window *, bool focus, void *);
        }
        CDATA;

    /**
     * Contains managed struct with event handlers.
     *
     * @phpstan-var CSaucerWindowEventsStruct
     */
    private CData $handlers;

    public function __construct(
        private SaucerInterface $api,
        private Window $window,
        private EventDispatcherInterface $dispatcher,
    ) {
        $this->handlers = $this->createEventHandlers();

        $this->listenEvents();
    }

    private function createEventHandlers(): CData
    {
        $struct = $this->api->new(self::WINDOW_HANDLER_STRUCT);

        $struct->onDecorated = $this->onDecorated(...);
        $struct->onMaximize = $this->onMaximize(...);
        $struct->onMinimize = $this->onMinimize(...);
        $struct->onClosing = $this->onClosing(...);
        $struct->onClosed = $this->onClosed(...);
        $struct->onResize = $this->onResize(...);
        $struct->onFocus = $this->onFocus(...);

        return $struct;
    }

    public function listenEvents(): void
    {
        /** @var CSaucerWindowEventsStruct $handlers */
        $handlers = $this->handlers;

        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_DECORATED, $handlers->onDecorated);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_MAXIMIZE, $handlers->onMaximize);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_MINIMIZE, $handlers->onMinimize);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_CLOSE, $handlers->onClosing);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_CLOSED, $handlers->onClosed);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_RESIZE, $handlers->onResize);
        $this->listen(WindowEvent::SAUCER_WINDOW_EVENT_FOCUS, $handlers->onFocus);
    }

    /**
     * @param WindowEvent::SAUCER_WINDOW_EVENT_* $event
     */
    private function listen(int $event, CData $callback): void
    {
        $this->api->saucer_window_on(
            window: $this->window->id->ptr,
            event: $event,
            callback: $callback,
            clearable: false,
            data: null,
        );
    }

    /**
     * @param WindowDecoration::SAUCER_WINDOW_DECORATION_* $decoration
     */
    private function onDecorated(CData $_, int $decoration): void
    {
        $this->dispatcher->dispatch(new WindowDecorated(
            subject: $this->window,
            isDecorated: $decoration !== WindowDecoration::SAUCER_WINDOW_DECORATION_NONE,
        ));
    }

    private function onMaximize(CData $_, bool $state): void
    {
        $this->dispatcher->dispatch(new WindowMaximized(
            subject: $this->window,
            isMaximized: $state,
        ));
    }

    private function onMinimize(CData $_, bool $state): void
    {
        $this->dispatcher->dispatch(new WindowMinimized(
            subject: $this->window,
            isMinimized: $state,
        ));
    }

    /**
     * @return Policy::SAUCER_POLICY_*
     */
    private function onClosing(CData $_): int
    {
        $this->dispatcher->dispatch($intention = new WindowClosing($this->window));

        if ($intention->isCancelled) {
            return Policy::SAUCER_POLICY_BLOCK;
        }

        return Policy::SAUCER_POLICY_ALLOW;
    }

    private function onClosed(CData $_): void
    {
        $this->dispatcher->dispatch(new WindowClosed($this->window));
    }

    /**
     * @param int<0, 2147483647> $width
     * @param int<0, 2147483647> $height
     */
    private function onResize(CData $_, int $width, int $height): void
    {
        $this->dispatcher->dispatch(new WindowResized(
            subject: $this->window,
            width: $width,
            height: $height,
        ));
    }

    private function onFocus(CData $_, bool $focus): void
    {
        $this->dispatcher->dispatch(new WindowFocused(
            subject: $this->window,
            isFocused: $focus,
        ));
    }
}
