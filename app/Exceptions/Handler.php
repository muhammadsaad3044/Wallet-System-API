<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $levels = [];

    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            if ($e instanceof ValidationException) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                ], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated',
                    'errors' => [],
                ], 401);
            }

            if ($e instanceof ModelNotFoundException) {
                return response()->json([
                    'status' => false,
                    'message' => 'Resource not found',
                    'errors' => [],
                ], 404);
            }

            if ($e instanceof RuntimeException) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                    'errors' => [],
                ], 422);
            }

            if ($e instanceof HttpException) {
                $status = $e->getStatusCode();
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage() ?: 'Error',
                    'errors' => [],
                ], $status);
            }

            // Fallback
            $code = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
            $message = config('app.debug') ? $e->getMessage() : 'Server Error';

            return response()->json([
                'status' => false,
                'message' => $message,
                'errors' => [],
            ], $code);
        }

        return parent::render($request, $e);
    }
}
