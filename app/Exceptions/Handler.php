<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler
{
    public function renderApi(Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof ApiException) {
            $status = $e->getCode() > 0 ? $e->getCode() : Response::HTTP_BAD_REQUEST;

            Log::info('Domain exception', [
                'code'    => $e->errorCode(),
                'message' => $e->publicMessage(),
            ]);

            return $this->json($status, $e->publicMessage());
        }

        if ($e instanceof ValidationException) {
            $errors = array_map(static fn (array $messages) => $messages[0] ?? '', $e->errors());

            return $this->json(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'Validation failed',
                ['errors' => $errors]
            );
        }

        if ($e instanceof AuthenticationException) {
            return $this->json(
                Response::HTTP_UNAUTHORIZED,
                'Anda belum terautentikasi. Silakan login terlebih dahulu.'
            );
        }

        if ($e instanceof AuthorizationException) {
            return $this->json(
                Response::HTTP_FORBIDDEN,
                $e->getMessage() ?: 'Anda tidak memiliki akses ke resource ini.'
            );
        }

        if ($e instanceof ModelNotFoundException) {
            return $this->json(
                Response::HTTP_NOT_FOUND,
                'Resource tidak ditemukan.'
            );
        }

        if ($e instanceof NotFoundHttpException) {
            return $this->json(
                Response::HTTP_NOT_FOUND,
                'Endpoint yang Anda akses tidak tersedia.'
            );
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return $this->json(
                Response::HTTP_METHOD_NOT_ALLOWED,
                'HTTP method tidak diizinkan untuk endpoint ini.'
            );
        }

        if ($e instanceof ThrottleRequestsException || $e instanceof TooManyRequestsHttpException) {
            return $this->json(
                Response::HTTP_TOO_MANY_REQUESTS,
                'Terlalu banyak request. Silakan coba beberapa saat lagi.'
            );
        }

        if ($e instanceof QueryException) {
            Log::error('Database error', ['exception' => $e]);

            return $this->json(
                Response::HTTP_SERVICE_UNAVAILABLE,
                'Terjadi gangguan pada database. Silakan coba lagi nanti.'
            );
        }

        if ($e instanceof HttpExceptionInterface) {
            return $this->json(
                $e->getStatusCode(),
                $e->getMessage() ?: 'Terjadi kesalahan pada request.'
            );
        }

        Log::critical('Unhandled exception', ['exception' => $e]);

        $extra = [];
        if (config('app.debug')) {
            $extra['errors'] = [
                'exception' => [$e::class],
                'message'   => [$e->getMessage()],
                'file'      => [$e->getFile().':'.$e->getLine()],
            ];
        }

        return $this->json(
            Response::HTTP_INTERNAL_SERVER_ERROR,
            'Terjadi kesalahan tak terduga pada server. Tim kami sudah diberi tahu.',
            $extra
        );
    }

    private function json(int $status, string $message, array $extra = []): JsonResponse
    {
        return response()->json(
            array_merge(['message' => $message], $extra),
            $status
        );
    }
}
