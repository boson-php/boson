<?php

declare(strict_types=1);

namespace Boson\WebView\Api\Schemes;

use Boson\Component\Http\Response;
use Boson\Contracts\Http\RequestInterface;
use Boson\Contracts\Http\ResponseInterface;
use Boson\Dispatcher\EventListener;
use Boson\Shared\Marker\RequiresDealloc;
use Boson\WebView\Api\LoadedWebViewExtension;
use Boson\WebView\Api\Schemes\Event\SchemeRequestReceived;
use Boson\WebView\WebView;
use FFI\CData;

final class SchemesProvider extends LoadedWebViewExtension implements SchemesProviderInterface
{
    /**
     * Status of the response to a request, which a listener has cancelled.
     */
    private const int STATUS_FORBIDDEN = 403;

    /**
     * Status of the response to a request, which nobody has answered.
     */
    private const int STATUS_NOT_FOUND = 404;

    /**
     * Status of the response to a request, which has failed with an error.
     */
    private const int STATUS_INTERNAL_SERVER_ERROR = 500;

    /**
     * @var list<non-empty-lowercase-string>
     */
    public readonly array $schemes;

    private readonly MimeTypeReader $mimeTypes;

    public function __construct(WebView $context, EventListener $listener)
    {
        parent::__construct($context, $listener);

        $this->mimeTypes = new MimeTypeReader();
        $this->schemes = $this->app->info->schemes;

        $this->createSchemeInterceptors($this->schemes);
    }

    /**
     * @param iterable<mixed, non-empty-lowercase-string> $schemes
     */
    private function createSchemeInterceptors(iterable $schemes): void
    {
        foreach ($schemes as $scheme) {
            $this->app->saucer->saucer_webview_handle_scheme(
                webview: $this->ptr,
                scheme: $scheme,
                handler: $this->onSafeRequest(...),
                data: null,
            );
        }
    }

    /**
     * Both the request and the executor belong to the library and are
     * released by it right after the callback returns.
     */
    private function onSafeRequest(CData $request, CData $executor): void
    {
        try {
            $this->onRequest($request, $executor);
        } catch (\Throwable $e) {
            $this->fail($executor, self::STATUS_INTERNAL_SERVER_ERROR);

            $this->app->poller->throw($e);
        }
    }

    private function onRequest(CData $request, CData $executor): void
    {
        $processable = $this->intent($intention = new SchemeRequestReceived(
            subject: $this->webview,
            request: $this->createRequest($request),
        ));

        // Deny the request in case of intention is cancelled.
        if ($processable === false) {
            $this->fail($executor, self::STATUS_FORBIDDEN);

            return;
        }

        // The request, which nobody has answered, must not
        // be left pending forever.
        if (($response = $intention->response) === null) {
            $this->fail($executor, self::STATUS_NOT_FOUND);

            return;
        }

        $this->accept($executor, $response);
    }

    /**
     * The request outlives the callback (it is read lazily and may be
     * kept by a listener), so it gets its own copy of the native one.
     */
    private function createRequest(CData $request): RequestInterface
    {
        return new LazyInitializedRequest(
            api: $this->app->saucer,
            ptr: $this->app->saucer->saucer_scheme_request_copy($request),
        );
    }

    /**
     * Answers with an empty response of the given status.
     *
     * The request is not rejected through the library on purpose:
     * a rejected request is never settled for the page on WebView2,
     * so its `fetch()` stays pending forever.
     *
     * @param int<400, 599> $status
     */
    private function fail(CData $executor, int $status): void
    {
        $this->accept($executor, new Response(status: $status));
    }

    private function accept(CData $executor, ResponseInterface $response): void
    {
        $stash = $this->createResponseStash($response);

        try {
            $struct = $this->createUnmanagedResponse($response, $stash);

            try {
                $this->app->saucer->saucer_scheme_executor_accept($executor, $struct);
            } finally {
                $this->app->saucer->saucer_scheme_response_free($struct);
            }
        } finally {
            $this->app->saucer->saucer_stash_free($stash);
        }
    }

    #[RequiresDealloc]
    private function createUnmanagedResponse(ResponseInterface $response, CData $stash): CData
    {
        $mime = $this->mimeTypes->getFromResponse($response);
        $struct = $this->app->saucer->saucer_scheme_response_new($stash, $mime);

        $status = \max(-2147483648, \min(2147483647, $response->status->code));

        $this->app->saucer->saucer_scheme_response_set_status($struct, $status);

        foreach ($response->headers as $header => $value) {
            $this->app->saucer->saucer_scheme_response_append_header($struct, $header, $value);
        }

        return $struct;
    }

    /**
     * The body is copied into the stash, so the PHP string
     * may be released right after that.
     */
    #[RequiresDealloc]
    private function createResponseStash(ResponseInterface $response): CData
    {
        // Avoid indirect property modification
        $body = $response->body;
        $length = \strlen($body);

        if ($length === 0) {
            return $this->app->saucer->saucer_stash_new_empty();
        }

        $buffer = $this->app->saucer->new('uint8_t[' . $length . ']');

        \FFI::memcpy($buffer, $body, $length);

        return $this->app->saucer->saucer_stash_new_from($buffer, $length);
    }
}
