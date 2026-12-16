<?php

declare(strict_types=1);

namespace Boson\Component\Uri\Exception;

use Boson\Contracts\Uri\Exception\InvalidArgumentExceptionInterface;

abstract class InvalidUriComponentException extends \InvalidArgumentException implements
    InvalidArgumentExceptionInterface {}
