<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\OrderVerificationController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminBundleController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminUserController;

if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    if ($_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        URL::forceScheme('https');
    } else {
        header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
        exit();
    }
}

// Search engine files
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');

// Public Storefront Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/bundles', [BundleController::class, 'index'])->name('bundles.index');
Route::get('/audios', [AudioController::class, 'index'])->name('audios.index');
Route::get('/product/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::view('/privacy-policy', 'storefront.legal.privacy')->name('legal.privacy');
Route::view('/terms', 'storefront.legal.terms')->name('legal.terms');
Route::view('/faq', 'storefront.faq')->name('faq');

// Shopping Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/sidebar-data', [CartController::class, 'sidebarData'])->name('cart.sidebarData');
Route::post('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/add-bundle/{id}', [CartController::class, 'addBundle'])->name('cart.addBundle');
Route::post('/cart/update/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/remove/{key}', [CartController::class, 'remove'])->name('cart.remove');

// Checkout & Payment Gateway Routes
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
Route::get('/paystack/callback', [CheckoutController::class, 'paystackCallback'])->name('paystack.callback');
Route::post('/paystack/webhook', [CheckoutController::class, 'paystackWebhook'])->name('paystack.webhook');
Route::get('/orders/{orderNumber}/pay', [CheckoutController::class, 'retryPayment'])->name('checkout.retry');

Route::get('/orders/{orderNumber}/success', function($orderNumber) {
    $order = \App\Models\Order::where('order_number', $orderNumber)->firstOrFail();
    return view('storefront.order_success', compact('order'));
})->name('checkout.success');

// Customer Auth Routes (Guest Only)
Route::middleware('guest')->group(function() {
    Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register']);
    Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login']);
});

// Customer Account & Order History (Auth Required)
Route::middleware('auth')->prefix('account')->name('account.')->group(function() {
    Route::get('/', [AccountController::class, 'index'])->name('dashboard');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/orders/{orderNumber}', [AccountController::class, 'showOrder'])->name('orders.show');
    Route::put('/details', [AccountController::class, 'updateDetails'])->name('details.update');
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});

// Admin Panel Routes (/admin) - Secured with Auth & Admin Middleware
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function() {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/verifications', [OrderVerificationController::class, 'index'])->name('verifications');
    Route::post('/verifications/{id}/approve', [OrderVerificationController::class, 'approve'])->name('verifications.approve');
    Route::post('/verifications/{id}/reject', [OrderVerificationController::class, 'reject'])->name('verifications.reject');
    Route::post('/orders/{id}/status', [OrderVerificationController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::get('/orders/{id}', [OrderVerificationController::class, 'show'])->name('orders.show');

    // Product Management Resource Routes
    Route::resource('products', AdminProductController::class);
    Route::post('products/{id}/toggle-active', [AdminProductController::class, 'toggleActive'])->name('products.toggleActive');

    // Category Management Resource Routes
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::post('categories/{id}/toggle-active', [AdminCategoryController::class, 'toggleActive'])->name('categories.toggleActive');

    // Product Bundles Management Routes
    Route::resource('bundles', AdminBundleController::class);
    Route::post('bundles/{id}/toggle-active', [AdminBundleController::class, 'toggleActive'])->name('bundles.toggleActive');

    // Checkout Settings ("Fill Your Box" & Minimum Order Quantity)
    Route::get('/settings/checkout', [AdminSettingsController::class, 'checkout'])->name('settings.checkout');
    Route::post('/settings/checkout', [AdminSettingsController::class, 'updateCheckout'])->name('settings.checkout.update');

    // Admin & Staff Logins Management Routes
    Route::resource('users', AdminUserController::class)->except(['create', 'edit', 'show']);
});

// Storage File Fallback Route (ensures uploaded assets serve reliably across all environments)
Route::get('/storage/{path}', function ($path) {
    // Only serve files that really are inside storage/app/public (no "../" tricks).
    $root = realpath(storage_path('app/public'));
    $fullPath = realpath(storage_path('app/public/' . $path));
    if (!$root || !$fullPath || !str_starts_with($fullPath, $root . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath);
})->where('path', '.*');
