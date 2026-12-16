<?php

declare(strict_types=1);

namespace Boson\Component\Http\Component\StatusCode\Category;

//
// This "$name" hack removes these constants from IDE autocomplete.
//

define($name = 'Boson\Component\Http\Component\StatusCode\Category\INFORMATIONAL', new HttpStatusCodeCategory('Informational', false));

define($name = 'Boson\Component\Http\Component\StatusCode\Category\SUCCESSFUL', new HttpStatusCodeCategory('Successful', false));

define($name = 'Boson\Component\Http\Component\StatusCode\Category\REDIRECTION', new HttpStatusCodeCategory('Redirection', false));

define($name = 'Boson\Component\Http\Component\StatusCode\Category\CLIENT_ERROR', new HttpStatusCodeCategory('Client Error', true));

define($name = 'Boson\Component\Http\Component\StatusCode\Category\SERVER_ERROR', new HttpStatusCodeCategory('Server Error', true));

define($name = 'Boson\Component\Http\Component\StatusCode\Category\INTERNAL', new HttpStatusCodeCategory('Internal', null));

unset($name);
