<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ProductNotFoundException extends RuntimeException implements ApiException
{
    public function __construct(public readonly ?int $productId = null)
    {
        parent::__construct(
            $productId === null
                ? 'Produk tidak ditemukan.'
                : "Produk dengan ID {$productId} tidak ditemukan.",
            Response::HTTP_NOT_FOUND
        );
    }

    public function errorCode(): string
    {
        return 'PRODUCT_NOT_FOUND';
    }

    public function publicMessage(): string
    {
        return $this->getMessage();
    }
}
