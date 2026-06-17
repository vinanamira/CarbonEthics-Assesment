<?php

namespace App\Services\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderServiceInterface
{
    public function list(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function find(int $id): Order;

    public function place(array $payload): Order;
}
