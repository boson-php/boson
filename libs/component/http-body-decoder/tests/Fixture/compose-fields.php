<?php

declare(strict_types=1);

// Prints the composed fields as JSON, the first argument is the path of the
// autoloader. It is run as a separate process, since the directives of PHP
// the composition depends on cannot be changed at runtime.

use Boson\Component\Http\Body\FormFieldsComposer;

require $argv[1];

// The names and the values contain each of the tested separators
echo \json_encode(new FormFieldsComposer()->composeFromFields([
    ['extra[box]', 'a&b;c'],
    ['tags[]', 'x'],
    ['tags[]', 'y'],
    ['a&b;c-d', '1'],
]), \JSON_THROW_ON_ERROR);
