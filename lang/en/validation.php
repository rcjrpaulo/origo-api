<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| API validation messages
|--------------------------------------------------------------------------
|
| Laravel changed the default text of these three rules after version 8
| ("must be" became "field must be"). Since origo-web shows the text of
| the "error" field directly to the user, the original API text is kept
| here. All other messages come from the framework itself.
|
*/

return [
    'array' => 'The :attribute must be an array.',
    'email' => 'The :attribute must be a valid email address.',
    'string' => 'The :attribute must be a string.',
];
