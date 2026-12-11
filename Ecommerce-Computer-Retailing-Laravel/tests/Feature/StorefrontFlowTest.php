<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_login_shop_checkout_and_view_their_order(): void
    {
        $product = Product::factory()->create(['name' => 'Ryzen Test Processor', 'price' => '11995.00', 'stock' => 5]);
        $address = 'Unit 4, 123 Sample Street, Manila';

        $this->get(route('register'))->assertOk();
        $this->post(route('register.store'), [
            'full_name' => 'Sam Customer',
            'email' => 'sam@example.com',
            'password' => 'securepass123',
            'password_confirmation' => 'securepass123',
            'role' => 'admin',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['email' => 'sam@example.com', 'role' => 'customer']);

        $this->post(route('login.store'), ['email' => 'SAM@example.com', 'password' => 'securepass123'])
            ->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()->assertSee('Ryzen Test Processor');
        $this->get(route('products.show', $product))->assertOk()->assertSee('Technical specifications');

        $this->post(route('cart.store', $product), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart.'.$product->id, 2);
        $this->patch(route('cart.update', $product), ['quantity' => 3])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart.'.$product->id, 3);
        $this->patch(route('cart.update', $product), ['quantity' => 6])
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('cart.'.$product->id, 3);
        $this->delete(route('cart.destroy', $product))
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing('cart.'.$product->id);
        $this->post(route('cart.store', $product), ['quantity' => 2])
            ->assertSessionHas('cart.'.$product->id, 2);
        $this->get(route('cart.index'))->assertOk()->assertSee('Ryzen Test Processor');
        $this->get(route('checkout.create'))->assertOk();

        $this->post(route('checkout.store'), [
            'shipping_address' => $address,
            'payment_method' => 'GCash',
        ])->assertRedirect(route('orders.index'));

        $order = Order::query()->with('items')->sole();
        $this->assertSame('Pending', $order->status);
        $this->assertSame('Ryzen Test Processor', $order->items->sole()->product_name);
        $this->assertSame('11995.00', $order->items->sole()->unit_price);
        $this->assertSame(2, $order->items->sole()->quantity);
        $this->assertSame(3, $product->fresh()->stock);
        $historyResponse = $this->get(route('orders.index'));
        $historyResponse->assertOk()->assertSessionMissing('cart')->assertSee('Ryzen Test Processor')->assertSee('GCash');
    }

    public function test_checkout_validation_keeps_stock_and_does_not_create_an_order(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 4]);

        $this->actingAs($customer)
            ->withSession(['cart' => [$product->id => 2]])
            ->post(route('checkout.store'), ['shipping_address' => 'short', 'payment_method' => 'Cash'])
            ->assertSessionHasErrors(['shipping_address', 'payment_method']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_catalog_escapes_product_names_instead_of_rendering_markup(): void
    {
        $product = Product::factory()->create(['name' => "<script>alert('xss')</script>"]);

        $response = $this->get(route('products.show', $product));

        $response->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false);
    }
}
