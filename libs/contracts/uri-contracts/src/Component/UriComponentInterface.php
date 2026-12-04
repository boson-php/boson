<?php

declare(strict_types=1);

namespace Boson\Contracts\Uri\Component;

use Boson\Contracts\ValueObject\StringValueObjectInterface;

/**
 * @template-covariant T of string = string
 * @template-extends StringValueObjectInterface<T>
 */
interface UriComponentInterface extends StringValueObjectInterface {}
