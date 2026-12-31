<?php

declare(strict_types=1);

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
            return response()->json(['error' => $this->validationMessage($e)], $e->status);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json(['error' => $e->getMessage()], 401);
        }

        return response()->json(['error' => $e->getMessage()], $this->statusCode($e));
    }

    /**
     * Junta o primeiro erro de cada campo em uma frase só.
     */
    private function validationMessage(ValidationException $e): string
    {
        /** @var array<string, array<int, string>> $errors */
        $errors = $e->errors();
        $message = '';

        foreach ($errors as $fieldErrors) {
            if (! empty($fieldErrors[0])) {
                $message .= "{$fieldErrors[0]} ";
            }
        }

        return $message;
    }

    /**
     * Status HTTP da resposta: a propriedade "status" vence o getStatusCode(), que vence o código da exceção.
     */
    private function statusCode(Exception $e): int
    {
        $statusCode = ! empty($e->getCode()) ? $e->getCode() : 500;
        $statusCode = method_exists($e, 'getStatusCode') && ! empty($e->getStatusCode()) ? $e->getStatusCode() : $statusCode;
        $statusCode = ! empty($e->status) ? $e->status : $statusCode;

        // Só usa o valor se for um status de erro HTTP entre 400 e 500. Códigos de exceção
        // que não são status HTTP (1, 200, "42S02" do banco...) e status acima de 500 viram 500.
        if (! is_int($statusCode) || $statusCode < 400 || $statusCode > 500) {
            return 500;
        }

        return $statusCode;
    }
}
