@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<section class="container py-5">
    <div class="section-heading"><span class="eyebrow">One last step</span><h1 class="mt-2">Checkout</h1><p>Your order will be saved securely and stock will update when it is placed.</p></div>
    @if($stockProblem)
        <div class="alert alert-warning" role="alert">One or more parts have changed stock. <a href="{{ route('cart.index') }}">Review your cart</a> before continuing.</div>
    @endif
    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <form method="post" action="{{ route('checkout.store') }}" class="surface-card p-4 p-md-5">
                @csrf
                <h2 class="h4 mb-4">Shipping and payment</h2>
                <div class="mb-4">
                    <label class="form-label" for="shipping_address">Complete shipping address</label>
                    <textarea class="form-control" id="shipping_address" name="shipping_address" rows="4" maxlength="1000" required>{{ old('shipping_address') }}</textarea>
                    <div class="form-text text-secondary">Include house or unit number, street, city, and province.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="payment_method">Payment method</label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        @foreach(['COD', 'GCash', 'Card'] as $paymentMethod)
                            <option value="{{ $paymentMethod }}" @selected(old('payment_method', 'COD') === $paymentMethod)>{{ $paymentMethod }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary rounded-pill px-4" type="submit" @disabled($stockProblem)>Place order <i class="bi bi-check2 ms-1"></i></button>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="surface-card p-4">
                <h2 class="h5 mb-3">Order summary</h2>
                @foreach($items as $item)
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary border-opacity-25">
                        <span>{{ $item['product']->name }} <span class="text-secondary">× {{ $item['quantity'] }}</span></span>
                        <strong>₱{{ number_format($item['lineTotal'], 2) }}</strong>
                    </div>
                @endforeach
                <div class="d-flex justify-content-between pt-3 fs-5"><strong>Subtotal</strong><strong>₱{{ number_format($subtotal, 2) }}</strong></div>
                <p class="small text-secondary mt-3 mb-0">Payment selection is recorded with the order. This demo does not process card or wallet payments.</p>
            </div>
        </div>
    </div>
</section>
@endsection
