<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $this->renderApiException($e);
            }

            return null;
        });
    }

    /**
     * Every API error has the shape: { "message": string, "errors"?: object }.
     */
    private function renderApiException(Throwable $e): JsonResponse
    {
        [$status, $message, $errors] = match (true) {
            $e instanceof ValidationException => [
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $e->getMessage(),
                $e->errors(),
            ],
            $e instanceof AuthenticationException => [
                Response::HTTP_UNAUTHORIZED,
                $e->getMessage() ?: 'Unauthenticated.',
                null,
            ],
            $e instanceof AuthorizationException && $e->status() === Response::HTTP_NOT_FOUND => [
                Response::HTTP_NOT_FOUND,
                'Resource not found.',
                null,
            ],
            $e instanceof AuthorizationException => [
                $e->status() ?? Response::HTTP_FORBIDDEN,
                $e->getMessage() ?: 'This action is unauthorized.',
                null,
            ],
            $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [
                Response::HTTP_NOT_FOUND,
                'Resource not found.',
                null,
            ],
            $e instanceof HttpExceptionInterface => [
                $e->getStatusCode(),
                $e->getMessage() ?: (Response::$statusTexts[$e->getStatusCode()] ?? 'Error'),
                null,
            ],
            default => [
                Response::HTTP_INTERNAL_SERVER_ERROR,
                config('app.debug') ? $e->getMessage() : 'Server error.',
                null,
            ],
        };

        $body = ['message' => $message];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json($body, $status, $headers);
    }
}
