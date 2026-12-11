<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = OrderItem::query()
            ->whereHas('order', fn ($query) => $query->where('status', '<>', 'Cancelled'))
            ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) AS revenue')
            ->value('revenue');
        $totalOrders = Order::query()->count();
        $lowStockCount = Product::query()->where('stock', '<=', 5)->count();
        $categoryCount = Category::query()->count();
        $recentOrders = Order::query()
            ->with(['user', 'items'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('totalRevenue', 'totalOrders', 'lowStockCount', 'categoryCount', 'recentOrders'));
    }
}
