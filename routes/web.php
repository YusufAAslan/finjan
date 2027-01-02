<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\CheckoutController as AdminCheckout;
use App\Http\Controllers\Admin\MemberController as AdminMember;
use App\Http\Controllers\Admin\ProductController as AdminProduct;
use App\Http\Controllers\Admin\StaffController as AdminStaff;
use App\Http\Controllers\Admin\RefundController as AdminRefund;
use App\Http\Controllers\Admin\ReportsController as AdminReports;
use App\Http\Controllers\Admin\MenuQrController as AdminMenuQr;
use App\Http\Controllers\Admin\PushCampaignController as AdminPushCampaign;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CupReadingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\CouponController as AdminCoupon;
use App\Http\Controllers\Admin\OnlineOrderController as AdminOnlineOrder;
use App\Http\Controllers\Member\AddressController as MemberAddress;
use App\Http\Controllers\Member\DashboardController as MemberDashboard;
use App\Http\Controllers\Member\OrderController as MemberOrder;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController as ShopCheckout;
use App\Http\Controllers\Member\ProfileController as MemberProfile;
use App\Http\Controllers\Member\PushSubscriptionController as MemberPushSubscription;
use App\Http\Controllers\MenuAssistantController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MembershipController;
use Illuminate\Support\Facades\Route;

// ─── Public Routes ────────────────────────────────────────────────────────────
Route::get('/',          [HomeController::class, 'index'])->name('home');
Route::get('/menu',      [MenuController::class, 'index'])->name('menu');
// "Ask Finjan" AI menu assistant: each question costs an API call, so keep the limit tight.
Route::post('/menu/assistant', MenuAssistantController::class)
     ->middleware('throttle:10,1')->name('menu.assistant');
Route::get('/membership',[MembershipController::class, 'index'])->name('membership');
// "The Cup's Secret": anyone can see the page. A reading costs AI credits, so only verified members get one.
// The named limit keeps its own count: unnamed ones share a single counter per member.
Route::get('/cup-reading', [CupReadingController::class, 'show'])->name('cup-reading.show');
Route::post('/cup-reading', [CupReadingController::class, 'store'])
     ->middleware(['auth', 'member', 'verified', 'throttle:5,1,cup-reading'])->name('cup-reading.store');

// ─── Shop: cart (visitors and members) ────────────────────────────────────────
Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'show'])->name('show');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/items', [CartController::class, 'add'])->name('add');
        Route::patch('/items/{product}', [CartController::class, 'update'])->name('update');
        Route::delete('/items/{product}', [CartController::class, 'remove'])->name('remove');
        Route::delete('/', [CartController::class, 'clear'])->name('clear');
    });

    Route::post('/coupon', [CartController::class, 'applyCoupon'])
         ->middleware('throttle:20,1')->name('coupon.apply');
    Route::delete('/coupon', [CartController::class, 'removeCoupon'])->name('coupon.remove');
});

// Placing an order needs a verified member account.
Route::middleware(['auth', 'member', 'verified'])->group(function () {
    Route::get('/checkout', [ShopCheckout::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [ShopCheckout::class, 'place'])
         ->middleware('throttle:10,1')->name('checkout.place');
});

// ─── Auth Routes ──────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',   [AuthController::class, 'login'])
         ->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // Looser than login: a café's Wi-Fi shares one IP between many new members.
    Route::post('/register',[AuthController::class, 'register'])
         ->middleware('throttle:20,1');

    Route::get('/forgot-password',        [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password',       [PasswordResetController::class, 'store'])
         ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password',        [PasswordResetController::class, 'update'])
         ->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
         ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
         ->middleware('throttle:6,1')->name('verification.send');
});

// ─── Admin / Staff Routes ─────────────────────────────────────────────────────
// `staff` middleware allows both staff and admin (see IsStaff).
Route::middleware(['auth', 'staff'])
     ->prefix('admin')
     ->name('admin.')
     ->group(function () {

    Route::get('/', [AdminDashboard::class, 'index'])->name('dashboard');
    Route::get('/checkout', [AdminCheckout::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [AdminCheckout::class, 'store'])->name('checkout.store');
    Route::post('/checkout/scan', [AdminCheckout::class, 'scan'])
         ->middleware('throttle:30,1')->name('checkout.scan');
    Route::get('/members/search', [AdminCheckout::class, 'search'])
         ->middleware('throttle:120,1')->name('members.search');

    // Online orders: staff work the queue, hand over and collect cash
    Route::get('/online-orders', [AdminOnlineOrder::class, 'index'])->name('online-orders.index');
    Route::get('/online-orders/{id}', [AdminOnlineOrder::class, 'show'])
         ->whereNumber('id')->name('online-orders.show');
    Route::post('/online-orders/{id}/advance', [AdminOnlineOrder::class, 'advance'])
         ->whereNumber('id')->middleware('throttle:60,1')->name('online-orders.advance');
    Route::post('/online-orders/{id}/complete', [AdminOnlineOrder::class, 'complete'])
         ->whereNumber('id')->middleware('throttle:60,1')->name('online-orders.complete');
    Route::post('/online-orders/{id}/cancel', [AdminOnlineOrder::class, 'cancel'])
         ->whereNumber('id')->middleware('throttle:30,1')->name('online-orders.cancel');

    Route::get('/refunds', [AdminRefund::class, 'index'])->name('refunds.index');
    Route::get('/refunds/{order}', [AdminRefund::class, 'show'])->name('refunds.show');
    Route::post('/refunds/{order}', [AdminRefund::class, 'store'])->name('refunds.store');

    // Members — staff can manage; only admin may delete
    Route::get('/members',              [AdminMember::class, 'index'])->name('members.index');
    Route::get('/members/{member}/edit',[AdminMember::class, 'edit'])->name('members.edit');
    Route::put('/members/{member}',     [AdminMember::class, 'update'])->name('members.update');
    Route::post('/members/{member}/points', [AdminMember::class, 'adjustPoints'])->name('members.points');

    // Products — staff can create/update; destroy is admin-only (below)
    Route::get('/menu-qr', [AdminMenuQr::class, 'show'])->name('menu-qr');
    Route::get('/menu-qr.svg', [AdminMenuQr::class, 'download'])->name('menu-qr.download');

    Route::resource('products', AdminProduct::class)
         ->except(['show', 'destroy'])
         ->names([
             'index'  => 'products.index',
             'create' => 'products.create',
             'store'  => 'products.store',
             'edit'   => 'products.edit',
             'update' => 'products.update',
         ]);

    Route::middleware('admin')->group(function () {
        Route::get('/reports', [AdminReports::class, 'index'])->name('reports.index');
        Route::get('/reports/data', [AdminReports::class, 'data'])->name('reports.data');
        Route::get('/reports/export', [AdminReports::class, 'export'])->name('reports.export');
        Route::get('/staff', [AdminStaff::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [AdminStaff::class, 'create'])->name('staff.create');
        Route::post('/staff', [AdminStaff::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}/edit', [AdminStaff::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{staff}', [AdminStaff::class, 'update'])->name('staff.update');
        Route::delete('/staff/{staff}', [AdminStaff::class, 'destroy'])->name('staff.destroy');
        Route::delete('/members/{member}', [AdminMember::class, 'destroy'])->name('members.destroy');
        Route::delete('/products/{product}', [AdminProduct::class, 'destroy'])->name('products.destroy');

        Route::resource('coupons', AdminCoupon::class)->except(['show']);

        Route::get('/push-campaigns', [AdminPushCampaign::class, 'index'])->name('push-campaigns.index');
        Route::get('/push-campaigns/create', [AdminPushCampaign::class, 'create'])->name('push-campaigns.create');
        Route::post('/push-campaigns', [AdminPushCampaign::class, 'store'])->name('push-campaigns.store');
        Route::get('/push-campaigns/{pushCampaign}', [AdminPushCampaign::class, 'show'])->name('push-campaigns.show');
        Route::post('/push-campaigns/{pushCampaign}/send', [AdminPushCampaign::class, 'send'])
             ->middleware('throttle:10,1')->name('push-campaigns.send');
        Route::delete('/push-campaigns/{pushCampaign}', [AdminPushCampaign::class, 'destroy'])->name('push-campaigns.destroy');
    });
});

// ─── Member Routes ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'member', 'verified'])
     ->prefix('member')
     ->name('member.')
     ->group(function () {

    Route::get('/',        [MemberDashboard::class, 'index'])->name('dashboard');
    Route::get('/points',  [MemberDashboard::class, 'points'])->name('points');
    Route::get('/qr',      [MemberDashboard::class, 'qr'])->middleware('throttle:30,1')->name('qr');

    Route::get('/orders',               [MemberOrder::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}',          [MemberOrder::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::post('/orders/{id}/cancel',  [MemberOrder::class, 'cancel'])
         ->whereNumber('id')->middleware('throttle:10,1')->name('orders.cancel');

    Route::resource('addresses', MemberAddress::class)
         ->except(['show'])->parameters(['addresses' => 'id'])->whereNumber('id');

    Route::get('/profile',          [MemberProfile::class, 'edit'])->name('profile');
    Route::put('/profile',          [MemberProfile::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [MemberProfile::class, 'updatePassword'])->name('profile.password');

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/push-subscriptions',   [MemberPushSubscription::class, 'store'])->name('push-subscriptions.store');
        Route::delete('/push-subscriptions', [MemberPushSubscription::class, 'destroy'])->name('push-subscriptions.destroy');
    });
});
