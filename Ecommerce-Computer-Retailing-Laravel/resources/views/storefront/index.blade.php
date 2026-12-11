@extends('layouts.app')

@section('title', 'Computer parts, chosen with care')

@section('content')
<section class="container">
    <div class="hero-shell">
        <div class="hero-content">
            <span class="eyebrow">Build something brilliant</span>
            <h1 class="hero-title">The right parts.<br><span class="gradient-text">A better build.</span></h1>
            <p class="hero-copy">Explore carefully picked processors, graphics cards, memory, and more. Find dependable parts for the PC you have in mind.</p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a class="btn btn-gradient rounded-pill px-4 py-2" href="#catalog">Explore the catalog <i class="bi bi-arrow-down-right ms-1"></i></a>
                <span class="hero-chip"><i class="bi bi-shield-check"></i> Secure checkout</span>
                <span class="hero-chip"><i class="bi bi-lightning-charge"></i> Real-time stock</span>
            </div>
            <div class="d-flex flex-wrap gap-5 mt-5">
                <div class="hero-stat"><strong>{{ $products->total() }}</strong> parts to explore</div>
                <div class="hero-stat"><strong>{{ $categories->count() }}</strong> hardware categories</div>
                <div class="hero-stat"><strong>PHP</strong> local pricing</div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5" id="catalog">
    <div class="section-heading d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
        <div>
            <span class="eyebrow">Find your next upgrade</span>
            <h2 class="mt-2">Parts catalog</h2>
            <p>Browse the essentials and compare the details that matter.</p>
        </div>
        <span class="hero-chip"><i class="bi bi-box-seam"></i> {{ $products->total() }} result{{ $products->total() === 1 ? '' : 's' }}</span>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="filter-pill {{ $categoryId === 0 ? 'active' : '' }}" href="{{ route('home', array_filter(['q' => $searchTerm ?: null])) }}#catalog">All parts</a>
        @foreach($categories as $category)
            <a class="filter-pill {{ $categoryId === $category->id ? 'active' : '' }}" href="{{ route('home', array_filter(['category' => $category->id, 'q' => $searchTerm ?: null])) }}#catalog">{{ $category->name }}</a>
        @endforeach
    </div>

    @if($products->isEmpty())
        <div class="empty-state"><i class="bi bi-search"></i><h3>No parts found</h3><p class="text-secondary mb-0">Try a different search or select another category.</p></div>
    @else
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-sm-6 col-xl-4">
                    <article class="card product-card">
                        <a class="product-image-wrap d-block" href="{{ route('products.show', $product) }}">
                            <img class="product-image" src="{{ $product->image_path ? asset($product->image_path) : asset('assets/images/product-placeholder.svg') }}" alt="{{ $product->name }}">
                        </a>
                        <div class="card-body">
                            <span class="product-category">{{ $product->category->name }} · {{ $product->brand }}</span>
                            <h3 class="product-title"><a class="text-decoration-none text-reset" href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                            <p class="product-description">{{ $product->description }}</p>
                            <div class="d-flex justify-content-between align-items-end mt-auto pt-2">
                                <div>
                                    <div class="product-price">₱{{ number_format((float) $product->price, 2) }}</div>
                                    <span class="stock-note {{ $product->stock <= 5 ? 'stock-low' : '' }}">{{ $product->stock > 0 ? $product->stock.' in stock' : 'Out of stock' }}</span>
                                </div>
                                <a class="btn btn-sm btn-outline-info rounded-pill px-3" href="{{ route('products.show', $product) }}">View part <i class="bi bi-arrow-up-right"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
</section>
@endsection
