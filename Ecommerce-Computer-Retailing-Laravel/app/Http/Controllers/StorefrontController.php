<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $searchTerm = trim($request->string('q')->toString());
        $categoryId = $request->integer('category');
        $categories = Category::query()->orderBy('id')->get();

        $products = Product::query()
            ->with('category')
            ->when($categoryId > 0, fn ($query) => $query->where('category_id', $categoryId))
            ->when($searchTerm !== '', function ($query) use ($searchTerm): void {
                $query->where(function ($productQuery) use ($searchTerm): void {
                    $productQuery
                        ->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('brand', 'like', "%{$searchTerm}%")
                        ->orWhere('description', 'like', "%{$searchTerm}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('storefront.index', compact('categories', 'products', 'searchTerm', 'categoryId'));
    }

    public function show(Product $product): View
    {
        $product->load('category');
        $specifications = array_filter(array_map('trim', explode("\n", $product->specifications)));

        return view('storefront.show', compact('product', 'specifications'));
    }
}
