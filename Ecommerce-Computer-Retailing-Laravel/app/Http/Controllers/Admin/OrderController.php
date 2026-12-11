<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const STATUSES = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

    public function index(): View
    {
        $orders = Order::query()
            ->with(['user', 'items'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.orders.index', compact('orders'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:'.implode(',', self::STATUSES)]]);
        $newStatus = $validated['status'];

        DB::transaction(function () use ($order, $newStatus): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $oldStatus = $lockedOrder->status;

            if ($oldStatus === $newStatus) {
                return;
            }

            if ($newStatus === 'Cancelled' || $oldStatus === 'Cancelled') {
                $items = $lockedOrder->items;
                $products = Product::query()
                    ->whereKey($items->pluck('product_id'))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
                    foreach ($items as $item) {
                        $product = $products->get($item->product_id);
                        if ($product === null || $product->stock < $item->quantity) {
                            throw ValidationException::withMessages([
                                'status' => 'Not enough stock is available to reopen this order.',
                            ]);
                        }
                    }

                    foreach ($items as $item) {
                        $products->get($item->product_id)->decrement('stock', $item->quantity);
                    }
                } elseif ($oldStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
                    foreach ($items as $item) {
                        $products->get($item->product_id)?->increment('stock', $item->quantity);
                    }
                }
            }

            $lockedOrder->update(['status' => $newStatus]);
        });

        return redirect()->route('admin.orders.index')->with('status', 'Order #'.$order->id.' status updated to '.$newStatus.'.');
    }
}
