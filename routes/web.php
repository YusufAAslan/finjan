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
Route::middleware(['auth', 'admin'])
     ->prefix('admin')
     ->name('admin.')
     ->group(function () {

    Route::get('/', [AdminDashboard::class, 'index'])->name('dashboard');

    // Members CRUD
    Route::get('/members',              [AdminMember::class, 'index'])->name('members.index');
    Route::get('/members/{member}/edit',[AdminMember::class, 'edit'])->name('members.edit');
    Route::put('/members/{member}',     [AdminMember::class, 'update'])->name('members.update');
    Route::post('/members/{member}/points', [AdminMember::class, 'adjustPoints'])->name('members.points');
    Route::delete('/members/{member}',  [AdminMember::class, 'destroy'])->name('members.destroy');

    // Products CRUD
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
});

// ─── Member Routes ────────────────────────────────────────────────────────────
Route::middleware(['auth', 'member'])
     ->prefix('member')
     ->name('member.')
     ->group(function () {

    Route::get('/',        [MemberDashboard::class, 'index'])->name('dashboard');
    Route::get('/points',  [MemberDashboard::class, 'points'])->name('points');

    Route::get('/profile',          [MemberProfile::class, 'edit'])->name('profile');
    Route::put('/profile',          [MemberProfile::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [MemberProfile::class, 'updatePassword'])->name('profile.password');
});
