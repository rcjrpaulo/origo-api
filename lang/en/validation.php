<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Mensagens de validação da API
|--------------------------------------------------------------------------
|
| O Laravel mudou o texto padrão destas três regras depois da versão 8
| ("must be" virou "field must be"). Como o origo-web mostra o texto do
| campo "error" direto para o usuário, mantemos aqui o texto original da
| API. As demais mensagens vêm do próprio framework.
|
*/

return [
    'array' => 'The :attribute must be an array.',
    'email' => 'The :attribute must be a valid email address.',
    'string' => 'The :attribute must be a string.',
];
