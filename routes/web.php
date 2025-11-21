<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\DashboardController;


// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', [LoginController::class, 'index'])->name('');
Route::post('/login', [LoginController::class, 'login'])->name('login');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/pelanggan', [DashboardController::class, 'pelanggan'])->name('pelanggan');
Route::get('/tambah', [DashboardController::class, 'tambah'])->name('tambah');
Route::get('/edit', [DashboardController::class, 'edit'])->name('edit');

Route::get('/mekanik', [DashboardController::class, 'mekanik'])->name('mekanik');

Route::post('/diagnosa/hasil', [DashboardController::class, 'proses'])->name('diagnosa.hasil');
Route::get('/mekanik/detail/{id}', [DashboardController::class, 'detailDiagnosa'])->name('mekanik.detail');

