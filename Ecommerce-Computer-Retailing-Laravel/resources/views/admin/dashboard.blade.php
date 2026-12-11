@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div><span class="eyebrow">Store overview</span><h1 class="mt-2 mb-0">Dashboard</h1></div>
        <a class="btn btn-outline-info rounded-pill px-3" href="{{ route('admin.products.index') }}"><i class="bi bi-plus-lg me-1"></i> Manage inventory</a>
    </div>
    <div class="row g-3 mb-5">
        <div class="col-sm-6 col-xl-3"><div class="metric-card"><div class="d-flex justify-content-between"><span class="metric-label">Revenue</span><span class="metric-icon"><i class="bi bi-currency-exchange"></i></span></div><div class="metric-value">₱{{ number_format((float) $totalRevenue, 2) }}</div><div class="small text-secondary mt-2">Excludes cancelled orders</div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="metric-card"><div class="d-flex justify-content-between"><span class="metric-label">Total orders</span><span class="metric-icon"><i class="bi bi-receipt"></i></span></div><div class="metric-value">{{ $totalOrders }}</div><div class="small text-secondary mt-2">Orders placed by customers</div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="metric-card"><div class="d-flex justify-content-between"><span class="metric-label">Low-stock products</span><span class="metric-icon"><i class="bi bi-exclamation-triangle"></i></span></div><div class="metric-value">{{ $lowStockCount }}</div><div class="small text-secondary mt-2">Stock at or below 5 units</div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="metric-card"><div class="d-flex justify-content-between"><span class="metric-label">Categories</span><span class="metric-icon"><i class="bi bi-grid"></i></span></div><div class="metric-value">{{ $categoryCount }}</div><div class="small text-secondary mt-2">Hardware departments</div></div></div>
    </div>
    <div class="section-heading d-flex justify-content-between align-items-end">
        <div><span class="eyebrow">Latest activity</span><h2 class="mt-2">Recent orders</h2></div>
        <a class="text-decoration-none" href="{{ route('admin.orders.index') }}">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="surface-card p-2 p-md-3">
        @if($recentOrders->isEmpty())
            <div class="empty-state border-0"><i class="bi bi-inbox"></i><h3>No orders yet</h3><p class="text-secondary mb-0">New customer orders will appear here.</p></div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($recentOrders as $order)
                        @php($statusClass = match($order->status) {'Pending' => 'text-bg-warning', 'Processing' => 'text-bg-info', 'Shipped' => 'text-bg-primary', 'Delivered' => 'text-bg-success', 'Cancelled' => 'text-bg-secondary', default => 'text-bg-light'})
                        <tr>
                            <td class="fw-semibold">#{{ $order->id }}</td>
                            <td>{{ $order->user->full_name }}</td>
                            <td>{{ $order->created_at->format('M j, Y') }}</td>
                            <td>{{ $order->payment_method }}</td>
                            <td>₱{{ number_format($order->items->sum(fn ($item) => (float) $item->unit_price * $item->quantity), 2) }}</td>
                            <td><span class="badge rounded-pill {{ $statusClass }}">{{ $order->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
