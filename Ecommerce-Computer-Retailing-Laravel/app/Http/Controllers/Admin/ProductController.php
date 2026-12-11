<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return $this->productList();
    }

    public function create(): View
    {
        return $this->productList();
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['image_path'] = $this->storeImage($request->file('image'));
        unset($validated['image']);

        Product::create($validated);

        return redirect()->route('admin.products.index')->with('status', 'Product added to the catalog.');
    }

    public function edit(Product $product): View
    {
        return $this->productList($product);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $newImagePath = $this->storeImage($request->file('image'));
        $oldImagePath = $product->image_path;
        unset($validated['image']);
        if ($newImagePath !== null) {
            $validated['image_path'] = $newImagePath;
        }

        try {
            $product->update($validated);
        } catch (\Throwable $exception) {
            $this->removeImage($newImagePath);
            throw $exception;
        }

        if ($newImagePath !== null) {
            $this->removeImage($oldImagePath);
        }

        return redirect()->route('admin.products.index')->with('status', 'Product details updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $imagePath = $product->image_path;

        try {
            $product->delete();
        } catch (QueryException) {
            return redirect()->route('admin.products.index')
                ->withErrors(['product' => 'This product is part of an order and cannot be deleted.']);
        }

        $this->removeImage($imagePath);

        return redirect()->route('admin.products.index')->with('status', 'Product removed from the catalog.');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'brand' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:10000'],
            'specifications' => ['required', 'string', 'max:8000'],
            'price' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    private function productList(?Product $editingProduct = null): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $products = Product::query()->with('category')->orderBy('name')->paginate(20);

        return view('admin.products.index', compact('categories', 'products', 'editingProduct'));
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        if ($image === null) {
            return null;
        }

        $directory = public_path('assets/uploads/products');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = strtolower($image->guessExtension() ?: $image->extension());
        $filename = bin2hex(random_bytes(16)).'.'.$extension;
        $image->move($directory, $filename);

        return 'assets/uploads/products/'.$filename;
    }

    private function removeImage(?string $imagePath): void
    {
        if ($imagePath === null || ! str_starts_with($imagePath, 'assets/uploads/products/')) {
            return;
        }

        $filename = basename($imagePath);
        if (! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename)) {
            return;
        }

        $fullPath = public_path('assets/uploads/products/'.$filename);
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
