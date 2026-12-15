<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;

/**
 * Occurs in case of the URI components violate the structural
 * rules of the URI.
 */
abstract class InvalidUriComponentException extends \InvalidArgumentException implements
    InvalidArgumentExceptionInterface {}
