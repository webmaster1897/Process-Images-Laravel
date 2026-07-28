<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Add these routes to your project's routes/web.php
|--------------------------------------------------------------------------
*/

// Page that shows the form + users table
Route::get('/user-page', [UserController::class, 'create'])->name('user.page');

// CRUD API endpoints consumed by the AJAX calls in userpage.blade.php
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::post('/users', [UserController::class, 'store']);
Route::put('/users/{id}', [UserController::class, 'update']);
Route::delete('/users/{id}', [UserController::class, 'destroy']);
