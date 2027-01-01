<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\ApiExceptionRenderer;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ApiExceptionRendererTest extends TestCase
{
    private function render(Exception $e, string $uri = '/api/v1/clients'): mixed
    {
        return (new ApiExceptionRenderer)($e, Request::create($uri));
    }

    public function test_it_ignores_requests_outside_the_api(): void
    {
        $this->assertNull($this->render(new RuntimeException('boom'), '/'));
        $this->assertNull($this->render(new RuntimeException('boom'), '/apix/v1'));
    }

    public function test_validation_errors_become_one_sentence_with_the_first_message_of_each_field(): void
    {
        $exception = ValidationException::withMessages([
            'name' => ['First name error.', 'Second name error.'],
            'blank' => [''],
            'email' => ['Email error.'],
        ]);

        $response = $this->render($exception);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(['error' => 'First name error. Email error. '], $response->getData(true));
    }

    public function test_authentication_errors_return_401(): void
    {
        $response = $this->render(new AuthenticationException);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(['error' => 'Unauthenticated.'], $response->getData(true));
    }

    #[DataProvider('exceptionsAndStatuses')]
    public function test_other_exceptions_return_their_message_and_status(Exception $exception, int $status): void
    {
        $response = $this->render($exception);

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame(['error' => $exception->getMessage()], $response->getData(true));
    }

    /**
     * Database error with a text SQLSTATE code, as PDO returns it.
     */
    private static function queryException(string $sqlState): QueryException
    {
        $pdoException = new class('SQLSTATE['.$sqlState.']') extends PDOException
        {
            public function withCode(string $code): static
            {
                $this->code = $code;

                return $this;
            }
        };

        return new QueryException('sqlite', 'select 1', [], $pdoException->withCode($sqlState));
    }

    /**
     * @return array<string, array{0: Exception, 1: int}>
     */
    public static function exceptionsAndStatuses(): array
    {
        $withStatusProperty = new class('with status') extends Exception
        {
            public int $status = 409;
        };

        return [
            'no code means 500' => [new RuntimeException('failed'), 500],
            'the exception code is used as status' => [new RuntimeException('I am a teapot', 418), 418],
            'codes above 500 are capped at 500' => [new RuntimeException('failed', 999), 500],
            'codes that are not an http error become 500' => [new RuntimeException('failed', 1), 500],
            'success codes are never used for an error' => [new RuntimeException('failed', 200), 500],
            'redirect codes are never used for an error' => [new RuntimeException('failed', 302), 500],
            'text codes from the database become 500' => [self::queryException('42S02'), 500],
            'numeric text codes from the database become 500' => [self::queryException('23000'), 500],
            'http 503 is capped at 500' => [new HttpException(503, 'under maintenance'), 500],
            'the lowest error status is kept' => [new HttpException(400, 'bad request'), 400],
            'http exceptions use their status code' => [new HttpException(404, 'not found'), 404],
            'the http status wins over the exception code' => [new HttpException(403, 'forbidden', null, [], 418), 403],
            'a status property wins over everything' => [$withStatusProperty, 409],
        ];
    }
}
