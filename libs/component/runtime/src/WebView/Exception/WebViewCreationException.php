<?php

declare(strict_types=1);

namespace Boson\WebView\Exception;

final class WebViewCreationException extends WebViewException
{
    public static function becauseNativeErrorOccurred(int $code, ?\Throwable $previous = null): self
    {
        $message = \sprintf('Could not create a webview, native error code is %d', $code);

        return new self($message, $code, $previous);
    }
}
