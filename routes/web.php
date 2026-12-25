<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Punto de entrada único: lleva a cada usuario al inicio de su rol.
    Route::get('dashboard', fn (Request $request) => redirect()->route($request->user()->role->homeRoute()))->name('dashboard');

    Route::middleware('role:client')->group(function () {
        Route::get('cliente', fn () => Inertia::render('client/Home'))->name('client.home');
    });

    Route::middleware('role:professional')->group(function () {
        Route::get('profesional', fn () => Inertia::render('professional/Home'))->name('professional.home');
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/', fn () => Inertia::render('admin/Home'))->name('admin.home');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
