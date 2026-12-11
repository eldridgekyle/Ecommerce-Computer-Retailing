@extends('layouts.app')

@section('title', 'My orders')

@section('content')
<section class="container py-5">
    <div class="section-heading"><span class="eyebrow">Your purchases</span><h1 class="mt-2">Order history</h1><p>Check the items and status for each of your orders.</p></div>
    @if($orders->isEmpty())
        <div class="empty-state">
            <i class="bi bi-receipt"></i>
            <h2>No orders yet</h2>
            <p class="text-secondary">When you place an order, its details will appear here.</p>
            <a class="btn btn-primary rounded-pill px-4" href="{{ route('home') }}">Browse parts</a>
        </div>
    @else
        <div class="surface-card p-2 p-md-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($orders as $order)
                        @php($statusClass = match($order->status) {'Pending' => 'text-bg-warning', 'Processing' => 'text-bg-info', 'Shipped' => 'text-bg-primary', 'Delivered' => 'text-bg-success', 'Cancelled' => 'text-bg-secondary', default => 'text-bg-light'})
                        <tr>
                            <td class="fw-semibold">#{{ $order->id }}</td>
                            <td>{{ $order->created_at->format('M j, Y') }}</td>
                            <td><ul class="mb-0 ps-3">@foreach($order->items as $item)<li>{{ $item->product_name }} × {{ $item->quantity }}</li>@endforeach</ul></td>
                            <td class="fw-semibold">₱{{ number_format($order->items->sum(fn ($item) => (float) $item->unit_price * $item->quantity), 2) }}</td>
                            <td>{{ $order->payment_method }}</td>
                            <td><span class="badge rounded-pill {{ $statusClass }}">{{ $order->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
@endsection
