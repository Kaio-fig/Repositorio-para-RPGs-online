<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\HomebrewItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('characters.index')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->name('login.store');
    Route::get('/criar-conta', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/criar-conta', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthController::class, 'logout'])->name('logout');
    Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/itens-proprios/criar', [HomebrewItemController::class, 'create'])->name('homebrew-items.create');
    Route::post('/itens-proprios', [HomebrewItemController::class, 'store'])->name('homebrew-items.store');
    Route::get('/personagens', [CharacterController::class, 'index'])->name('characters.index');
    Route::get('/personagens/criar', [CharacterController::class, 'create'])->name('characters.create');
    Route::post('/personagens', [CharacterController::class, 'store'])->name('characters.store');
    Route::get('/personagens/{characterId}', [CharacterController::class, 'show'])->whereNumber('characterId')->name('characters.show');
    Route::get('/personagens/{characterId}/editar', [CharacterController::class, 'edit'])->whereNumber('characterId')->name('characters.edit');
    Route::put('/personagens/{characterId}', [CharacterController::class, 'update'])->whereNumber('characterId')->name('characters.update');
    Route::delete('/personagens/{characterId}', [CharacterController::class, 'destroy'])->whereNumber('characterId')->name('characters.destroy');
});
