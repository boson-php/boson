<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

/**
 * @template-covariant T of IdInterface = IdInterface
 */
interface IdentifiableInterface
{
    /**
     * @var T
     */
    public IdInterface $id { get; }
}
