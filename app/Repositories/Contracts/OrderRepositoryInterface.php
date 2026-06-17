<?php

namespace App\Repositories\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    public function findByIdWithItems(int $id): ?Order;

    public function create(array $data): Order;

    public function attachItems(Order $order, array $items): void;

    public function refreshTotal(Order $order, string $total): Order;
}
