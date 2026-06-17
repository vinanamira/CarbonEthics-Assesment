<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class EmptyOrderException extends RuntimeException implements ApiException
{
    public function __construct()
    {
        parent::__construct(
            'Order harus berisi minimal 1 item produk.',
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    public function errorCode(): string
    {
        return 'EMPTY_ORDER';
    }

    public function publicMessage(): string
    {
        return $this->getMessage();
    }
}
