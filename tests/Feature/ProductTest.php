<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        return User::factory()->admin()->create()->createToken('test')->plainTextToken;
    }

    private function userToken(): string
    {
        return User::factory()->create()->createToken('test')->plainTextToken;
    }

    public function test_anyone_can_list_products(): void
    {
        Product::factory()->count(3)->create();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'items',
                    'meta' => ['current_page', 'per_page', 'total', 'last_page'],
                ],
            ]);
    }

    public function test_anyone_can_view_product_detail(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);
    }

    public function test_show_returns_404_when_product_missing(): void
    {
        $this->getJson('/api/products/9999')
            ->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_user_role_cannot_create_product(): void
    {
        $token = $this->userToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/products', [
                'name' => 'Foo', 'price' => 100,
            ])
            ->assertStatus(403)
            ->assertJsonStructure(['message']);
    }

    public function test_admin_can_create_product(): void
    {
        $token = $this->adminToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/products', [
                'name'   => 'New Product',
                'price'  => 250000,
                'status' => 'active',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'New Product');

        $this->assertDatabaseHas('products', ['name' => 'New Product']);
    }

    public function test_admin_create_product_validation_failure(): void
    {
        $token = $this->adminToken();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/products', [
                'price' => -10,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonStructure(['message', 'errors' => ['name', 'price']]);

        $errors = $response->json('errors');
        $this->assertIsString($errors['name']);
        $this->assertIsString($errors['price']);
    }

    public function test_admin_can_update_product(): void
    {
        $token   = $this->adminToken();
        $product = Product::factory()->create();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/products/{$product->id}", ['name' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated');
    }

    public function test_admin_can_delete_product(): void
    {
        $token   = $this->adminToken();
        $product = Product::factory()->create();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/products/{$product->id}")
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
