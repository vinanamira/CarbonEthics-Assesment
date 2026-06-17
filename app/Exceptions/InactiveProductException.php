<?php

namespace App\Exceptions;

use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class InactiveProductException extends RuntimeException implements ApiException
{
    public function __construct(public readonly array $productIds = [])
    {
        $ids = empty($productIds) ? '' : ' (ID: '.implode(', ', $productIds).')';

        parent::__construct(
            "Produk tidak aktif atau tidak tersedia{$ids}.",
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    public function errorCode(): string
    {
        return 'PRODUCT_INACTIVE';
    }

    public function publicMessage(): string
    {
        return $this->getMessage();
    }
}
