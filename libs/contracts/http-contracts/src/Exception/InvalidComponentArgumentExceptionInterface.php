<?php

declare(strict_types=1);

namespace Boson\Contracts\Http\Exception;

/**
 * An error that occurs in case of an invalid argument is passed to one
 * of the HTTP message components (e.g., an invalid header name).
 */
interface InvalidComponentArgumentExceptionInterface extends HttpExceptionInterface {}
