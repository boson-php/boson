<?php

declare(strict_types=1);

namespace Boson\WebView\Api\Scripts;

use Boson\Contracts\Id\IdentifiableInterface;
use JetBrains\PhpStorm\Language;

final readonly class LoadedScript implements
    IdentifiableInterface,
    \Stringable
{
    public function __construct(
        public LoadedScriptId $id,
        #[Language('JavaScript')]
        public string $code,
        public bool $isPermanent,
        public LoadedScriptLoadingTime $time,
    ) {}

    public function __toString(): string
    {
        return $this->code;
    }
}
