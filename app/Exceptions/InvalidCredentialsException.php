<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class InvalidCredentialsException extends RuntimeException implements ApiException
{
    public function __construct()
    {
        parent::__construct(
            'Email atau password yang Anda masukkan salah.',
            Response::HTTP_UNAUTHORIZED
        );
    }

    public function errorCode(): string
    {
        return 'INVALID_CREDENTIALS';
    }

    public function publicMessage(): string
    {
        return $this->getMessage();
    }
}
