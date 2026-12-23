<?php

declare(strict_types=1);

namespace Boson\Component\Http\Body\Exception;

use Boson\Contracts\Http\Exception\HttpExceptionInterface;

class BodyDecoderException extends \RuntimeException implements HttpExceptionInterface {}
