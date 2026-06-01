<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\MemberController as AdminMember;
use App\Http\Controllers\Admin\ProductController as AdminProduct;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\DashboardController as MemberDashboard;
use App\Http\Controllers\Member\ProfileController as MemberProfile;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MembershipController;
use Illuminate\Support\Facades\Route;

// ─── Public Routes ────────────────────────────────────────────────────────────
Route::get('/',          [HomeController::class, 'index'])->name('home');
Route::get('/menu',      [MenuController::class, 'index'])->name('menu');
Route::get('/membership',[MembershipController::class, 'index'])->name('membership');

// ─── Auth Routes ──────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',   [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',[AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ─── Admin Routes ─────────────────────────────────────────────────────────────
//
//  Access matrix:
//  ┌───────────────────────────────────────┬───────┬───────┐
//  │ Route                                 │ admin │ staff │
//  ├───────────────────────────────────────┼───────┼───────┤
//  │ Dashboard                             │  ✓    │  ✓    │
//  │ Members – list / edit / adjust points │  ✓    │  ✓    │
//  │ Products – full CRUD                  │  ✓    │  ✓    │
//  │ Members – create / delete             │  ✓    │  ✗    │
//  └───────────────────────────────────────┴───────┴───────┘

Route::middleware(['auth', 'role:admin|staff'])
     ->prefix('admin')
     ->name('admin.')
     ->group(function () {

    // ── Shared: admin & staff ──────────────────────────────────────────────

    Route::get('/', [AdminDashboard::class, 'index'])->name('dashboard');

    Route::get('/members',                   [AdminMember::class, 'index'])->name('members.index');
    Route::get('/members/{member}/edit',     [AdminMember::class, 'edit'])->name('members.edit');
    Route::put('/members/{member}',          [AdminMember::class, 'update'])->name('members.update');
    Route::post('/members/{member}/points',  [AdminMember::class, 'adjustPoints'])->name('members.points');

    Route::resource('products', AdminProduct::class)
         ->except(['show'])
         ->names([
             'index'   => 'products.index',
             'create'  => 'products.create',
             'store'   => 'products.store',
             'edit'    => 'products.edit',
             'update'  => 'products.update',
             'destroy' => 'products.destroy',
         ]);

    // ── Admin only: user account management ───────────────────────────────
    Route::middleware('role:admin')->group(function () {
        Route::get('/members/create',    [AdminMember::class, 'create'])->name('members.create');
        Route::post('/members',          [AdminMember::class, 'store'])->name('members.store');
        Route::delete('/members/{member}', [AdminMember::class, 'destroy'])->name('members.destroy');
    });
});

// ─── Member Routes ────────────────────────────────────────────────────────────
//
//  Protected by `auth` only. Admin/staff users who somehow land here are
//  redirected to their own dashboard from within the controller, so we don't
//  need Spatie's `role:member` middleware here — it would cause a hard 403
//  for any user whose Spatie role assignment ever failed.
Route::middleware('auth')
     ->prefix('member')
     ->name('member.')
     ->group(function () {

    Route::get('/',        [MemberDashboard::class, 'index'])->name('dashboard');
    Route::get('/points',  [MemberDashboard::class, 'points'])->name('points');

    Route::get('/profile',          [MemberProfile::class, 'edit'])->name('profile');
    Route::put('/profile',          [MemberProfile::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [MemberProfile::class, 'updatePassword'])->name('profile.password');
});
