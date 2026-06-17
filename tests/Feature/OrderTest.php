<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_create_order_with_active_products(): void
    {
        $p1 = Product::factory()->create(['price' => 10000]);
        $p2 = Product::factory()->create(['price' => 5000]);

        $response = $this->postJson('/api/orders', [
            'customer_name'  => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items'          => [
                ['product_id' => $p1->id, 'qty' => 2],
                ['product_id' => $p2->id, 'qty' => 3],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total_price', '35000.00')
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_order_rejects_inactive_product(): void
    {
        $active   = Product::factory()->create(['price' => 1000]);
        $inactive = Product::factory()->inactive()->create(['price' => 2000]);

        $this->postJson('/api/orders', [
            'customer_name'  => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items'          => [
                ['product_id' => $active->id,   'qty' => 1],
                ['product_id' => $inactive->id, 'qty' => 1],
            ],
        ])->assertStatus(422)->assertJsonStructure(['message']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_order_validation_failure_when_items_missing(): void
    {
        $this->postJson('/api/orders', [
            'customer_name'  => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items'          => [],
        ])->assertStatus(422)
          ->assertJsonStructure(['message', 'errors']);
    }

    public function test_order_rejects_unknown_product_id(): void
    {
        $this->postJson('/api/orders', [
            'customer_name'  => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items'          => [
                ['product_id' => 999999, 'qty' => 1],
            ],
        ])->assertStatus(422)
          ->assertJsonStructure(['message', 'errors']);
    }

    public function test_list_orders_requires_authentication(): void
    {
        $this->getJson('/api/orders')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    public function test_list_orders_forbidden_for_non_admin(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->getJson('/api/orders')
            ->assertStatus(403)
            ->assertJsonStructure(['message']);
    }

    public function test_admin_can_list_orders(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create(), ['*']);

        $this->getJson('/api/orders')->assertOk();
    }

    public function test_duplicate_product_ids_are_merged(): void
    {
        $p = Product::factory()->create(['price' => 1000]);

        $response = $this->postJson('/api/orders', [
            'customer_name'  => 'Budi',
            'customer_email' => 'budi@mail.com',
            'items'          => [
                ['product_id' => $p->id, 'qty' => 2],
                ['product_id' => $p->id, 'qty' => 3],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total_price', '5000.00')
            ->assertJsonCount(1, 'data.items');
    }
}
