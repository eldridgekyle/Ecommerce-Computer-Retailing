<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        $productIds = array_map('intval', array_keys($cart));
        $products = Product::query()->whereKey($productIds)->orderBy('name')->get()->keyBy('id');
        $items = [];
        $cleanCart = [];
        $subtotal = 0.0;

        foreach ($cart as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

            if ($quantity === false || $quantity < 1 || ! $products->has($productId)) {
                continue;
            }

            $product = $products->get($productId);
            $lineTotal = (float) $product->price * $quantity;
            $stockOk = $quantity <= $product->stock && $product->stock > 0;
            $items[] = compact('product', 'quantity', 'lineTotal', 'stockOk');
            $cleanCart[$productId] = $quantity;
            $subtotal += $lineTotal;
        }

        $request->session()->put('cart', $cleanCart);

        return view('cart.index', compact('items', 'subtotal'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:2147483647']]);

        if ($product->stock < 1) {
            return back()->withErrors(['quantity' => 'This part is currently out of stock.']);
        }

        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        $currentQuantity = (int) ($cart[$product->id] ?? 0);
        $requestedQuantity = (int) $validated['quantity'];

        if ($currentQuantity + $requestedQuantity > $product->stock) {
            return back()->withErrors(['quantity' => 'Your cart quantity cannot exceed the available stock.']);
        }

        $cart[$product->id] = $currentQuantity + $requestedQuantity;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Added to your cart.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:2147483647']]);
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];

        if (! array_key_exists($product->id, $cart)) {
            return back()->withErrors(['cart' => 'That cart item could not be found.']);
        }

        $quantity = (int) $validated['quantity'];
        if ($quantity > $product->stock) {
            return back()->withErrors(['quantity' => 'The requested quantity is higher than available stock.']);
        }

        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Cart quantity updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Item removed from your cart.');
    }
}
