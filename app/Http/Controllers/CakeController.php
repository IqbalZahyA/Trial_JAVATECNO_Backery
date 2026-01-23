<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cake;
use App\Models\Order;
use App\Models\User;

class CakeController extends Controller
{
    public function dashboard()
    {
        $cakes = Cake::all();

        $orders = Order::with('cake')
                    ->where('user_id', auth()->id())
                    ->latest()
                    ->get();
        return view('dashboard', compact('cakes', 'orders'));
    }

    public function show($slug)
    {
        $cake = \App\Models\Cake::where('slug', $slug)->firstOrFail();
        return view('pages.productdetail', compact('cake'));
    }
}
