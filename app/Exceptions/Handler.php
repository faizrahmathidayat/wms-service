<?php

namespace App\Exceptions;

use GoldenMom\Middleware\Traits\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    use ApiResponse;

    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if (!$request->expectsJson() && !$request->is('api/*')) {
            return parent::render($request, $e);
        }

        if ($e instanceof ValidationException) {
            return $this->errorResponse('The given data was invalid.', 422, $e->errors());
        }

        if ($e instanceof ModelNotFoundException) {
            return $this->errorResponse('Data tidak ditemukan.', 404);
        }

        if ($e instanceof NotFoundHttpException) {
            return $this->errorResponse('Endpoint tidak ditemukan.', 404);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return $this->errorResponse('Method tidak diizinkan.', 405);
        }

        if ($e instanceof AuthenticationException) {
            return $this->errorResponse('Unauthenticated.', 401);
        }

        if ($e instanceof HttpException) {
            return $this->errorResponse($e->getMessage() ?: 'HTTP Error.', $e->getStatusCode());
        }

        // Fallback: 500
        return $this->errorResponse($e->getMessage(), 500);
    }
}
