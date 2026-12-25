<?php

declare(strict_types=1);

namespace Boson\Component\Container;

/**
 * An object whose resources can be freed before it is destroyed.
 *
 * @api
 */
interface DisposableInterface
{
    /**
     * Whether the object can no longer be used.
     */
    public bool $isDisposed { get; }

    /**
     * Frees everything held by the object right now, without waiting
     * for the object to be destroyed. Repeated calls have no effect.
     */
    public function dispose(): void;
}
