<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_order_from_cart(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $product = Product::factory()->create(['stock' => 10]);

        $this->postJson("/api/v1/cart/products/{$product->id}", [
            'quantity' => 2,
        ])->assertCreated();

        $response = $this->postJson('/api/v1/orders', []);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'total', 'items']]);
    }
}

