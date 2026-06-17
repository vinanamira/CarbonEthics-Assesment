<?php

namespace App\Services;

use App\Exceptions\EmptyOrderException;
use App\Exceptions\InactiveProductException;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Contracts\OrderServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderService implements OrderServiceInterface
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    public function list(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->paginate($filters, $perPage);
    }

    public function find(int $id): Order
    {
        $order = $this->orders->findByIdWithItems($id);

        if (! $order) {
            abort(404, 'Order tidak ditemukan.');
        }

        return $order;
    }

    public function place(array $payload): Order
    {
        $items = $this->normalizeItems($payload['items'] ?? []);

        if (empty($items)) {
            throw new EmptyOrderException();
        }

        return DB::transaction(function () use ($payload, $items) {
            $productIds = array_keys($items);
            $products   = $this->products->findActiveByIds($productIds);
            $foundIds   = $products->pluck('id')->all();
            $missingIds = array_values(array_diff($productIds, $foundIds));

            if (! empty($missingIds)) {
                throw new InactiveProductException($missingIds);
            }

            $order = $this->orders->create([
                'customer_name'  => $payload['customer_name'],
                'customer_email' => $payload['customer_email'],
                'status'         => Order::STATUS_PENDING,
                'total_price'    => 0,
            ]);

            $rows  = [];
            $total = '0.00';

            foreach ($products as $product) {
                $qty      = $items[$product->id];
                $price    = (string) $product->price;
                $subtotal = bcmul($price, (string) $qty, 2);
                $total    = bcadd($total, $subtotal, 2);

                $rows[] = [
                    'product_id' => $product->id,
                    'qty'        => $qty,
                    'price'      => $price,
                    'subtotal'   => $subtotal,
                ];
            }

            $this->orders->attachItems($order, $rows);

            return $this->orders->refreshTotal($order, $total);
        });
    }

    private function normalizeItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $productId = isset($item['product_id']) ? (int) $item['product_id'] : 0;
            $qty       = isset($item['qty']) ? (int) $item['qty'] : 0;

            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $normalized[$productId] = ($normalized[$productId] ?? 0) + $qty;
        }

        return $normalized;
    }
}
