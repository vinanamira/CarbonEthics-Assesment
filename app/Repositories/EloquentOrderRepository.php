<?php

namespace App\Repositories;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Order::query()->with('items.product');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['customer_email'])) {
            $query->where('customer_email', $filters['customer_email']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function findByIdWithItems(int $id): ?Order
    {
        return Order::with('items.product')->find($id);
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function attachItems(Order $order, array $items): void
    {
        $order->items()->createMany($items);
    }

    public function refreshTotal(Order $order, string $total): Order
    {
        $order->total_price = $total;
        $order->save();

        return $order->fresh('items.product');
    }
}
