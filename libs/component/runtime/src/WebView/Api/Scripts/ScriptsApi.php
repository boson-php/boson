<?php

declare(strict_types=1);

namespace Boson\WebView\Api\Scripts;

use Boson\Component\Saucer\ScriptTime;
use Boson\Dispatcher\EventListener;
use Boson\WebView\Api\LoadedWebViewExtension;
use Boson\WebView\WebView;
use JetBrains\PhpStorm\Language;

/**
 * @template-implements \IteratorAggregate<mixed, LoadedScript>
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\WebView
 */
final class ScriptsApi extends LoadedWebViewExtension implements
    ScriptsApiInterface,
    \IteratorAggregate
{
    /**
     * List of loaded scripts.
     *
     * @var \SplObjectStorage<LoadedScript, mixed>
     */
    private readonly \SplObjectStorage $scripts;

    public function __construct(WebView $context, EventListener $listener)
    {
        parent::__construct($context, $listener);

        $this->scripts = new \SplObjectStorage();
    }

    public function eval(#[Language('JavaScript')] string $code): void
    {
        if (\trim($code) === '') {
            return;
        }

        $this->app->saucer->saucer_webview_execute($this->ptr, $code);
    }

    public function preload(#[Language('JavaScript')] string $code, bool $permanent = false): LoadedScript
    {
        return $this->inject($code, $permanent, LoadedScriptLoadingTime::OnCreated);
    }

    public function add(#[Language('JavaScript')] string $code): LoadedScript
    {
        return $this->inject($code, false, LoadedScriptLoadingTime::OnReady);
    }

    private function inject(string $code, bool $isPermanent, LoadedScriptLoadingTime $time): LoadedScript
    {
        $id = $this->app->saucer->saucer_webview_inject(
            webview: $this->ptr,
            code: $code,
            type: self::getScriptTime($time),
            noFrames: true,
            // A permanent script survives the removal of all the scripts
            clearable: !$isPermanent,
        );

        $script = new LoadedScript(
            id: LoadedScriptId::fromScriptId($id),
            code: $code,
            isPermanent: $isPermanent,
            time: $time,
        );

        $this->scripts[$script] = null;

        return $script;
    }

    /**
     * @return ScriptTime::SAUCER_SCRIPT_TIME_*
     */
    private static function getScriptTime(LoadedScriptLoadingTime $time): int
    {
        if ($time === LoadedScriptLoadingTime::OnReady) {
            return ScriptTime::SAUCER_SCRIPT_TIME_READY;
        }

        return ScriptTime::SAUCER_SCRIPT_TIME_CREATION;
    }

    public function count(): int
    {
        return \count($this->scripts);
    }

    public function getIterator(): \Traversable
    {
        return $this->scripts;
    }
}
