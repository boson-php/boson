<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;

/**
 * Occurs in case of the URI components violate the structural rules
 * of the URI, i.e. the combination of the values is impossible.
 *
 * Note: The characters of the values are NOT validated: It is
 *       a responsibility of the code that creates the components.
 */
abstract class InvalidUriComponentException extends \InvalidArgumentException implements
    InvalidArgumentExceptionInterface {}
