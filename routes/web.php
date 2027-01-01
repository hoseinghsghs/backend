<?php

use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/login', Login::class)->name('admin.login');

Route::middleware('admin')->group(function () {
    Route::get('/admin', Dashboard::class)->name('admin.dashboard');
});
