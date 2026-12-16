<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\Protocol;

//
// This "$name" hack removes these constants from IDE autocomplete.
//

define($name = 'Boson\Component\Http\Component\Protocol\HTTP_1_0', new HttpProtocol('1.0'));

define($name = 'Boson\Component\Http\Component\Protocol\HTTP_1_1', new HttpProtocol('1.1'));

define($name = 'Boson\Component\Http\Component\Protocol\HTTP_2_0', new HttpProtocol('2'));

define($name = 'Boson\Component\Http\Component\Protocol\HTTP_3_0', new HttpProtocol('3'));

unset($name);
