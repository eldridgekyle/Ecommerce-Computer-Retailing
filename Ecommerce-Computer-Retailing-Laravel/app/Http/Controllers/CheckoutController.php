<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const PAYMENT_METHODS = ['COD', 'GCash', 'Card'];

    public function create(Request $request): RedirectResponse|View
    {
        $cart = $this->cart($request);
        if ($cart === []) {
            return redirect()->route('cart.index')->with('status', 'Add a part to your cart before checking out.');
        }

        [$items, $subtotal, $stockProblem] = $this->summary($cart);

        return view('checkout.create', compact('items', 'subtotal', 'stockProblem'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'min:10', 'max:1000'],
            'payment_method' => ['required', 'in:'.implode(',', self::PAYMENT_METHODS)],
        ]);
        $cart = $this->cart($request);

        if ($cart === []) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Add a part to your cart before checking out.']);
        }

        $productIds = array_map('intval', array_keys($cart));

        $order = DB::transaction(function () use ($cart, $productIds, $validated): Order {
            $products = Product::query()
                ->whereKey($productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($cart)) {
                throw ValidationException::withMessages(['cart' => 'A product in this cart is no longer available.']);
            }

            foreach ($cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if ($product === null || $quantity < 1 || $quantity > $product->stock) {
                    throw ValidationException::withMessages(['cart' => 'Stock changed while you were checking out. Review your cart and try again.']);
                }
            }

            $order = Order::create([
                'user_id' => auth()->id(),
                'shipping_address' => trim($validated['shipping_address']),
                'payment_method' => $validated['payment_method'],
                'status' => 'Pending',
            ]);

            foreach ($cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                $product->decrement('stock', $quantity);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);
            }

            return $order;
        });

        $request->session()->forget('cart');

        return redirect()->route('orders.index')->with('status', 'Order placed successfully. Your order number is #'.$order->id.'.');
    }

    /** @return array<int, int> */
    private function cart(Request $request): array
    {
        $cart = $request->session()->get('cart', []);
        if (! is_array($cart)) {
            return [];
        }

        $validCart = [];
        foreach ($cart as $productId => $quantity) {
            $productId = filter_var($productId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($productId !== false && $productId > 0 && $quantity !== false && $quantity > 0) {
                $validCart[$productId] = $quantity;
            }
        }

        return $validCart;
    }

    /** @param array<int, int> $cart
     * @return array{0: array<int, array{product: Product, quantity: int, lineTotal: float, stockOk: bool}>, 1: float, 2: bool}
     */
    private function summary(array $cart): array
    {
        $products = Product::query()->whereKey(array_keys($cart))->orderBy('name')->get()->keyBy('id');
        $items = [];
        $subtotal = 0.0;
        $stockProblem = $products->count() !== count($cart);

        foreach ($cart as $productId => $quantity) {
            $product = $products->get((int) $productId);
            if ($product === null) {
                continue;
            }

            $lineTotal = (float) $product->price * $quantity;
            $stockOk = $quantity <= $product->stock && $product->stock > 0;
            $stockProblem = $stockProblem || ! $stockOk;
            $items[] = compact('product', 'quantity', 'lineTotal', 'stockOk');
            $subtotal += $lineTotal;
        }

        return [$items, $subtotal, $stockProblem];
    }
}
