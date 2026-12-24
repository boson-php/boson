<?php

declare(strict_types=1);

namespace Boson\WebView\Api\Scripts;

use Boson\Contracts\Id\IntIdInterface;

/**
 * Identifier of the script within its webview.
 *
 * @template-implements IntIdInterface<int<0, max>>
 */
final readonly class LoadedScriptId implements IntIdInterface
{
    /**
     * @param int<0, max> $id
     */
    private function __construct(
        private int $id,
    ) {}

    /**
     * Returns new {@see LoadedScriptId} instance from the identifier,
     * which the webview has assigned to the injected script.
     *
     * @api
     *
     * @param int<0, max> $id
     */
    public static function fromScriptId(int $id): self
    {
        return new self($id);
    }

    public function toInteger(): int
    {
        return $this->id;
    }

    public function equals(mixed $other): bool
    {
        return $other === $this
            || ($other instanceof self
                && $this->id === $other->id);
    }

    /**
     * @return non-empty-string
     */
    public function __toString(): string
    {
        return \sprintf('%s(%d)', self::class, $this->id);
    }
}
