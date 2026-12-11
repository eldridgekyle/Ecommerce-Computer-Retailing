<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_products(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $productData = [
            'name' => 'Test Graphics Card',
            'brand' => 'ExampleTech',
            'category_id' => $category->id,
            'description' => 'A graphics card created by the admin workflow test.',
            'specifications' => "Memory: 8 GB\nInterface: PCIe 4.0",
            'price' => '15999.00',
            'stock' => 6,
        ];

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard');
        $this->get(route('admin.orders.index'))->assertOk()->assertSee('No orders to show');
        $this->get(route('admin.products.index'))->assertOk();
        $this->post(route('admin.products.store'), $productData)
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['name' => 'Test Graphics Card', 'price' => '15999.00']);

        $product = Product::query()->where('name', 'Test Graphics Card')->sole();
        $this->put(route('admin.products.update', $product), [...$productData, 'name' => 'Updated Graphics Card', 'price' => '16999.00'])
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Updated Graphics Card', 'price' => '16999.00']);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_customer_is_forbidden_from_admin_routes(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_cancelling_restores_stock_and_reopening_reserves_it_again(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3, 'price' => '300.00']);
        $order = Order::factory()->for($customer)->create(['status' => 'Processing']);
        OrderItem::factory()->for($order, 'order')->for($product)->create([
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => '300.00',
        ]);

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($customer->full_name)
            ->assertSee($product->name);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'Cancelled'])
            ->assertRedirect(route('admin.orders.index'));
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame('Cancelled', $order->fresh()->status);

        $this->patch(route('admin.orders.update', $order), ['status' => 'Processing'])
            ->assertRedirect(route('admin.orders.index'));
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame('Processing', $order->fresh()->status);

        $this->patch(route('admin.orders.update', $order), ['status' => 'Cancelled']);
        $product->update(['stock' => 1]);
        $this->patch(route('admin.orders.update', $order), ['status' => 'Processing'])
            ->assertSessionHasErrors('status');
        $this->assertSame('Cancelled', $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
    }
}
