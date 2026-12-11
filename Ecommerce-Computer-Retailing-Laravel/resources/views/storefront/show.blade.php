@extends('layouts.app')

@section('title', $product->name)

@section('content')
<section class="container py-5">
    <div class="row g-5 align-items-start">
        <div class="col-lg-6">
            <img class="detail-image" src="{{ $product->image_path ? asset($product->image_path) : asset('assets/images/product-placeholder.svg') }}" alt="{{ $product->name }}">
        </div>
        <div class="col-lg-6">
            <a class="text-decoration-none small" href="{{ route('home', ['category' => $product->category_id]) }}"><i class="bi bi-arrow-left"></i> {{ $product->category->name }}</a>
            <div class="product-category mt-4">{{ $product->brand }} · {{ $product->category->name }}</div>
            <h1 class="display-font mt-2 mb-3">{{ $product->name }}</h1>
            <p class="text-secondary fs-5">{{ $product->description }}</p>
            <div class="product-price display-font my-4">₱{{ number_format((float) $product->price, 2) }}</div>
            <p class="stock-note {{ $product->stock <= 5 ? 'stock-low' : '' }}"><i class="bi bi-box-seam me-1"></i> {{ $product->stock > 0 ? $product->stock.' available' : 'Currently out of stock' }}</p>
            @if($product->stock > 0)
                <form method="post" action="{{ route('cart.store', $product) }}" class="row g-2 align-items-end mt-3">
                    @csrf
                    <div class="col-auto">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input class="form-control" id="quantity" name="quantity" type="number" min="1" max="{{ $product->stock }}" value="1" required>
                    </div>
                    <div class="col-auto"><button class="btn btn-primary rounded-pill px-4" type="submit"><i class="bi bi-bag-plus me-1"></i> Add to cart</button></div>
                </form>
            @endif
            <div class="surface-card p-4 mt-5">
                <h2 class="h5 mb-3">Technical specifications</h2>
                <ul class="spec-list mb-0">@foreach($specifications as $specification)<li>{{ $specification }}</li>@endforeach</ul>
            </div>
        </div>
    </div>
</section>
@endsection
