<?php

declare(strict_types=1);

namespace Boson\Contracts\Id;

/**
 * Representation of an entity that can be identified.
 *
 * @template-covariant T of IdInterface = IdInterface
 */
interface IdentifiableInterface
{
    /**
     * Provides an identifier of an entity.
     *
     * @var T
     */
    public IdInterface $id { get; }
}
