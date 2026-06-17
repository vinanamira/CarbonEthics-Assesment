<?php

namespace App\Services;

use App\Exceptions\ProductNotFoundException;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Contracts\ProductServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService implements ProductServiceInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    public function list(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->products->paginate($filters, $perPage);
    }

    public function find(int $id): Product
    {
        $product = $this->products->findById($id);

        if (! $product) {
            throw new ProductNotFoundException($id);
        }

        return $product;
    }

    public function create(array $data): Product
    {
        return $this->products->create($data);
    }

    public function update(int $id, array $data): Product
    {
        $product = $this->find($id);

        return $this->products->update($product, $data);
    }

    public function delete(int $id): bool
    {
        $product = $this->find($id);

        return $this->products->delete($product);
    }
}
