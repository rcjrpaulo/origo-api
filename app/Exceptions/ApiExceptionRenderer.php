<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Standard API errors: every exception on "api/*" routes becomes {"error": "message"}.
 *
 * It is the same rule that lived in App\Exceptions\Handler in Laravel 8,
 * now registered in bootstrap/app.php.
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
     * Joins the first error of each field into a single sentence.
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
     * HTTP status of the response: the "status" property wins over getStatusCode(), which wins over the exception code.
     */
    private function statusCode(Exception $e): int
    {
        $statusCode = ! empty($e->getCode()) ? $e->getCode() : 500;
        $statusCode = method_exists($e, 'getStatusCode') && ! empty($e->getStatusCode()) ? $e->getStatusCode() : $statusCode;
        $statusCode = ! empty($e->status) ? $e->status : $statusCode;

        // Only uses the value when it is an HTTP error status between 400 and 500. Exception codes
        // that are not an HTTP status (1, 200, "42S02" from the database...) and statuses above 500 become 500.
        if (! is_int($statusCode) || $statusCode < 400 || $statusCode > 500) {
            return 500;
        }

        return $statusCode;
    }
}
