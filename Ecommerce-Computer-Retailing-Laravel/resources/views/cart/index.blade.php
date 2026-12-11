@extends('layouts.app')

@section('title', 'Your cart')

@section('content')
<section class="container py-5">
    <div class="section-heading"><span class="eyebrow">Your build list</span><h1 class="mt-2">Shopping cart</h1></div>
    @if($items === [])
        <div class="empty-state">
            <i class="bi bi-bag"></i>
            <h2>Your cart is empty</h2>
            <p class="text-secondary">Explore the catalog and find a part for your build.</p>
            <a class="btn btn-primary rounded-pill px-4" href="{{ route('home') }}">Browse parts</a>
        </div>
    @else
        @if(collect($items)->contains(fn ($item) => ! $item['stockOk']))
            <div class="alert alert-warning" role="alert">One or more quantities are above current stock. Update them before checkout.</div>
        @endif
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="surface-card p-2 p-md-3">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Part</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
                            <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="{{ $item['product']->image_path ? asset($item['product']->image_path) : asset('assets/images/product-placeholder.svg') }}" alt="" width="62" height="52" class="rounded object-fit-cover">
                                            <div>
                                                <a class="text-decoration-none fw-semibold" href="{{ route('products.show', $item['product']) }}">{{ $item['product']->name }}</a>
                                                <div class="small text-secondary">{{ $item['product']->brand }}</div>
                                                @if(! $item['stockOk'])<div class="small text-warning">Only {{ $item['product']->stock }} available</div>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>₱{{ number_format((float) $item['product']->price, 2) }}</td>
                                    <td>
                                        <form method="post" action="{{ route('cart.update', $item['product']) }}" class="d-flex gap-2">
                                            @csrf @method('PATCH')
                                            <input class="form-control form-control-sm" style="width: 76px" type="number" name="quantity" min="1" max="{{ max(1, $item['product']->stock) }}" value="{{ $item['quantity'] }}" aria-label="Quantity for {{ $item['product']->name }}">
                                            <button class="btn btn-sm btn-outline-info" type="submit" aria-label="Update quantity"><i class="bi bi-arrow-repeat"></i></button>
                                        </form>
                                    </td>
                                    <td class="fw-semibold">₱{{ number_format($item['lineTotal'], 2) }}</td>
                                    <td>
                                        <form method="post" action="{{ route('cart.destroy', $item['product']) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove {{ $item['product']->name }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="surface-card p-4">
                    <h2 class="h5">Order summary</h2>
                    <div class="d-flex justify-content-between my-4"><span class="text-secondary">Subtotal</span><strong>₱{{ number_format($subtotal, 2) }}</strong></div>
                    <p class="small text-secondary">Shipping details are collected during checkout.</p>
                    @if(collect($items)->contains(fn ($item) => ! $item['stockOk']))
                        <button class="btn btn-secondary w-100 rounded-pill" type="button" disabled>Update stock quantities first</button>
                    @else
                        <a class="btn btn-primary w-100 rounded-pill" href="{{ route('checkout.create') }}">Continue to checkout <i class="bi bi-arrow-right ms-1"></i></a>
                    @endif
                    <a class="btn btn-link w-100 mt-2 text-decoration-none" href="{{ route('home') }}#catalog">Continue shopping</a>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection
