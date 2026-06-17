<?php

namespace Tests\Unit;

use App\Exceptions\ApiException;
use App\Exceptions\EmptyOrderException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\ProductNotFoundException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class ExceptionStatusTest extends TestCase
{
    public function test_invalid_credentials_is_401(): void
    {
        $e = new InvalidCredentialsException();

        $this->assertInstanceOf(ApiException::class, $e);
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $e->getCode());
        $this->assertSame('INVALID_CREDENTIALS', $e->errorCode());
        $this->assertNotEmpty($e->publicMessage());
    }

    public function test_product_not_found_is_404(): void
    {
        $e = new ProductNotFoundException(42);

        $this->assertInstanceOf(ApiException::class, $e);
        $this->assertSame(Response::HTTP_NOT_FOUND, $e->getCode());
        $this->assertSame('PRODUCT_NOT_FOUND', $e->errorCode());
        $this->assertStringContainsString('42', $e->publicMessage());
    }

    public function test_inactive_product_is_422(): void
    {
        $e = new InactiveProductException([1, 5]);

        $this->assertInstanceOf(ApiException::class, $e);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $e->getCode());
        $this->assertSame('PRODUCT_INACTIVE', $e->errorCode());
        $this->assertStringContainsString('1, 5', $e->publicMessage());
    }

    public function test_empty_order_is_422(): void
    {
        $e = new EmptyOrderException();

        $this->assertInstanceOf(ApiException::class, $e);
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $e->getCode());
        $this->assertSame('EMPTY_ORDER', $e->errorCode());
        $this->assertNotEmpty($e->publicMessage());
    }
}
