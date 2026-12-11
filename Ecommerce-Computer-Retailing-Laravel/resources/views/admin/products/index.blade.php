@extends('layouts.app')

@section('title', 'Products')

@section('content')
<section class="container py-5">
    <div class="section-heading"><span class="eyebrow">Catalog management</span><h1 class="mt-2">Products</h1><p>Add parts, update technical details, and keep stock counts current.</p></div>
    <div class="row g-4 align-items-start">
        <div class="col-xl-5">
            <div class="surface-card p-4">
                <h2 class="h4">{{ $editingProduct ? 'Edit product' : 'Add a product' }}</h2>
                <p class="small text-secondary">Use one specification per line. Images can be JPG, PNG, or WebP up to 3 MB.</p>
                @if($editingProduct?->image_path)
                    <img class="rounded mb-3" src="{{ asset($editingProduct->image_path) }}" alt="{{ $editingProduct->name }}" width="120" height="90" style="object-fit: cover">
                @endif
                <form method="post" action="{{ $editingProduct ? route('admin.products.update', $editingProduct) : route('admin.products.store') }}" enctype="multipart/form-data">
                    @csrf
                    @if($editingProduct) @method('PUT') @endif
                    <div class="mb-3"><label class="form-label" for="name">Product name</label><input class="form-control" id="name" name="name" maxlength="180" value="{{ old('name', $editingProduct?->name) }}" required></div>
                    <div class="row g-3">
                        <div class="col-sm-6 mb-3"><label class="form-label" for="brand">Brand</label><input class="form-control" id="brand" name="brand" maxlength="100" value="{{ old('brand', $editingProduct?->brand) }}" required></div>
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $editingProduct?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="10000" required>{{ old('description', $editingProduct?->description) }}</textarea></div>
                    <div class="mb-3"><label class="form-label" for="specifications">Technical specifications</label><textarea class="form-control" id="specifications" name="specifications" rows="5" maxlength="8000" required>{{ old('specifications', $editingProduct?->specifications) }}</textarea></div>
                    <div class="row g-3">
                        <div class="col-sm-6 mb-3"><label class="form-label" for="price">Price in PHP</label><input class="form-control" id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $editingProduct?->price) }}" required></div>
                        <div class="col-sm-6 mb-3"><label class="form-label" for="stock">Stock count</label><input class="form-control" id="stock" name="stock" type="number" min="0" step="1" value="{{ old('stock', $editingProduct?->stock ?? 0) }}" required></div>
                    </div>
                    <div class="mb-4"><label class="form-label" for="image">Product image</label><input class="form-control" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><div class="form-text text-secondary">Leave empty to keep the current image or use the placeholder.</div></div>
                    <button class="btn btn-primary rounded-pill px-4" type="submit">{{ $editingProduct ? 'Save changes' : 'Add product' }}</button>
                    @if($editingProduct)<a class="btn btn-outline-light rounded-pill px-4 ms-1" href="{{ route('admin.products.index') }}">Cancel</a>@endif
                </form>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="surface-card p-2 p-md-3">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
                        <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td><div class="d-flex align-items-center gap-3"><img src="{{ $product->image_path ? asset($product->image_path) : asset('assets/images/product-placeholder.svg') }}" alt="" width="55" height="48" class="rounded object-fit-cover"><div><div class="fw-semibold">{{ $product->name }}</div><div class="small text-secondary">{{ $product->brand }}</div></div></div></td>
                                <td>{{ $product->category->name }}</td>
                                <td>₱{{ number_format((float) $product->price, 2) }}</td>
                                <td><span class="{{ $product->stock <= 5 ? 'text-warning' : '' }}">{{ $product->stock }}</span></td>
                                <td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-info" href="{{ route('admin.products.edit', $product) }}" aria-label="Edit {{ $product->name }}"><i class="bi bi-pencil"></i></a><form method="post" action="{{ route('admin.products.destroy', $product) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $product->name }}"><i class="bi bi-trash"></i></button></form></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No products have been added yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $products->links() }}</div>
            </div>
        </div>
    </div>
</section>
@endsection
