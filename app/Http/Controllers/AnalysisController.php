<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Cake;

class AnalysisController extends Controller
{
    public function analysis()
    {
        $orders = Order::with('cake')->get();
        $totalRevenue = Order::sum('total_price');
        $totalOrders = Order::count();
        $lowStock = Cake::where('stock', '<', 5)->get();

        return view('admin.analysis', compact('orders', 'totalRevenue', 'totalOrders', 'lowStock'));
    }
}
