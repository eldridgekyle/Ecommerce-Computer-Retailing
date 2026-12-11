@extends('layouts.app')

@section('title', 'Orders')

@section('content')
<section class="container py-5">
    <div class="section-heading"><span class="eyebrow">Customer activity</span><h1 class="mt-2">Orders</h1><p>Review order details and keep customers updated on delivery progress.</p></div>
    @if($orders->isEmpty())
        <div class="empty-state"><i class="bi bi-receipt"></i><h2>No orders to show</h2><p class="text-secondary mb-0">Customer orders will appear here after checkout.</p></div>
    @else
        <div class="d-grid gap-3">
            @foreach($orders as $order)
                @php($statusClass = match($order->status) {'Pending' => 'text-bg-warning', 'Processing' => 'text-bg-info', 'Shipped' => 'text-bg-primary', 'Delivered' => 'text-bg-success', 'Cancelled' => 'text-bg-secondary', default => 'text-bg-light'})
                <article class="surface-card p-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2"><h2 class="h5 mb-0">Order #{{ $order->id }}</h2><span class="badge rounded-pill {{ $statusClass }}">{{ $order->status }}</span></div>
                            <div class="small text-secondary mt-2">{{ $order->user->full_name }} · {{ $order->user->email }} · {{ $order->created_at->format('M j, Y g:i A') }}</div>
                        </div>
                        <form method="post" action="{{ route('admin.orders.update', $order) }}" class="d-flex flex-wrap gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <label class="visually-hidden" for="status-{{ $order->id }}">Order status</label>
                            <select class="form-select form-select-sm" id="status-{{ $order->id }}" name="status">
                                @foreach(['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $orderStatus)
                                    <option value="{{ $orderStatus }}" @selected($order->status === $orderStatus)>{{ $orderStatus }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-primary rounded-pill px-3" type="submit">Update</button>
                        </form>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-lg-7">
                            <div class="small text-uppercase text-secondary fw-bold mb-2">Items</div>
                            <ul class="list-unstyled mb-0">
                                @foreach($order->items as $item)
                                    <li class="d-flex justify-content-between gap-3 py-1"><span>{{ $item->product_name }} <span class="text-secondary">× {{ $item->quantity }}</span></span><span>₱{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</span></li>
                                @endforeach
                            </ul>
                            <div class="d-flex justify-content-between border-top border-secondary border-opacity-25 pt-2 mt-2 fw-semibold"><span>Order total</span><span>₱{{ number_format($order->items->sum(fn ($item) => (float) $item->unit_price * $item->quantity), 2) }}</span></div>
                        </div>
                        <div class="col-lg-5 small"><div class="text-uppercase text-secondary fw-bold mb-2">Delivery</div><div class="text-light">{!! nl2br(e($order->shipping_address)) !!}</div><div class="text-secondary mt-2">Payment: {{ $order->payment_method }}</div></div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
