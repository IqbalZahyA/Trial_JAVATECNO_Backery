<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CakeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AnalysisController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\Cake;


// XENDIT CALLBACK

// API PAYMENT (untuk popup)
Route::get('/api/payment/status', [OrderController::class, 'paymentStatus'])->middleware('auth');
Route::post('/api/payment/create', [OrderController::class, 'createPayment'])->middleware('auth');
Route::post('/api/payment/process', [OrderController::class, 'processPayment'])->middleware('auth');
Route::get('/api/orders/pending', [OrderController::class, 'getPendingOrders'])->middleware('auth');

Route::get('/', function () {
    return view('auth.login');
});

// ROUTE CAKE
Route::get('/dashboard', [CakeController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// ADMIN ROUTES
Route::middleware(['auth', 'admin'])->group(function () {
    // Arahkan ke AnalysisController, bukan lagi ke view langsung
    Route::get('/analysis', [AnalysisController::class, 'analysis'])->name('analysis');
});

// PUBLIC ROUTES
Route::get('/about', function () {
    return view('pages.about');
})->middleware(['auth', 'verified'])->name('about');

Route::get('/contact', function () {
    return view('pages.contact');
})->middleware(['auth', 'verified'])->name('contact');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// PRODUK DETAIL
Route::get('/product/{slug}', [CakeController::class, 'show'])->name('product.detail');

// ORDERING
Route::post('/order', [OrderController::class, 'store'])
    ->name('order.store')
    ->middleware('auth');

Route::get('/api/search-cakes', function (Illuminate\Http\Request $request) {
    $query = $request->get('q');
    return Cake::where('name', 'LIKE', "%{$query}%")
                ->select('id', 'name', 'slug', 'price', 'image') 
                ->limit(5)
                ->get();
});

// BREEZE
require __DIR__.'/auth.php';