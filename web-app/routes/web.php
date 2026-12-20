<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CsvImportController;
use App\Livewire\DatasetManager;
use App\Livewire\ModelTraining;
use App\Livewire\ProductIndex;
use App\Livewire\RestockPredictor;
use App\Livewire\TreeVisualizer;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/products');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/products', ProductIndex::class)->name('products.index');
    Route::get('/datasets', DatasetManager::class)->name('datasets.index');
    Route::post('/datasets/import', [CsvImportController::class, 'store'])->name('datasets.import');
    Route::get('/models', ModelTraining::class)->name('models.index');
    Route::get('/tree', TreeVisualizer::class)->name('tree.index');
    Route::get('/predict', RestockPredictor::class)->name('predict.index');
    Route::get('/guide', function () {
        return view('guide.index')->layout('layouts.app', ['title' => 'Panduan Aplikasi']);
    })->name('guide.index');
});
