<?php

namespace Tests\Unit;

use App\Exceptions\ApiExceptionRenderer;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ApiExceptionRendererTest extends TestCase
{
    private function render(Exception $e, string $uri = '/api/v1/clientes'): mixed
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
            'nome' => ['Primeiro erro do nome.', 'Segundo erro do nome.'],
            'vazio' => [''],
            'email' => ['Erro do email.'],
        ]);

        $response = $this->render($exception);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(['error' => 'Primeiro erro do nome. Erro do email. '], $response->getData(true));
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
     * @return array<string, array{0: Exception, 1: int}>
     */
    public static function exceptionsAndStatuses(): array
    {
        $withStatusProperty = new class('com status') extends Exception
        {
            public int $status = 409;
        };

        return [
            'no code means 500' => [new RuntimeException('falhou'), 500],
            'the exception code is used as status' => [new RuntimeException('sou um bule', 418), 418],
            'codes above 500 are capped at 500' => [new RuntimeException('falhou', 999), 500],
            'http exceptions use their status code' => [new HttpException(404, 'não achei'), 404],
            'the http status wins over the exception code' => [new HttpException(403, 'proibido', null, [], 418), 403],
            'a status property wins over everything' => [$withStatusProperty, 409],
        ];
    }
}
