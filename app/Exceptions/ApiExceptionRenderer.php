<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Padrão de erros da API: toda exceção em rotas "api/*" vira {"error": "mensagem"}.
 *
 * É a mesma regra que ficava em App\Exceptions\Handler no Laravel 8,
 * agora registrada em bootstrap/app.php.
 */
class ApiExceptionRenderer
{
    public function __invoke(Exception $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($e instanceof ValidationException) {
            $errors = '';
            foreach ($e->errors() as $error) {
                if (empty($error[0])) {
                    continue;
                }

                $errors .= "{$error[0]} ";
            }

            return response()->json(['error' => $errors], $e->status);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json(['error' => $e->getMessage()], 401);
        }

        $statusCode = ! empty($e->getCode()) ? $e->getCode() : 500;
        $statusCode = method_exists($e, 'getStatusCode') && ! empty($e->getStatusCode()) ? $e->getStatusCode() : $statusCode;
        $statusCode = ! empty($e->status) ? $e->status : $statusCode;
        $statusCode = $statusCode > 500 ? 500 : $statusCode;

        return response()->json(['error' => $e->getMessage()], $statusCode);
    }
}
