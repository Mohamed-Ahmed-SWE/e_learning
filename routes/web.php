<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/browse', [BrowseController::class, 'index'])->name('browse.index');
    Route::get('/browse/{id}', [BrowseController::class, 'show'])->name('browse.show');
    Route::post('/browse', [BrowseController::class, 'store'])->name('browse.store');

    Route::get('/pdf/{book}', [PdfController::class, 'show'])->name('pdf.show');
    Route::get('/pdf/{book}/file', [PdfController::class, 'file'])->name('pdf.file');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'can:isAdmin'])->group(function () {
    Route::get('/user', [UserController::class, 'index'])->name('user.index');
    Route::post('/user', [UserController::class, 'store'])->name('user.store');
    Route::put('/user/{user}', [UserController::class, 'update'])->name('user.update');
    Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
    Route::post('/user/{user}', [UserController::class, 'addPenalty'])->name('user.addPenalty');
    Route::post('/user/{user}/penalties', [UserController::class, 'destroyPenalty'])->name('user.destroyPenalty');

    Route::get('/books', [BookController::class, 'index'])->name('book.index');
    Route::post('/books', [BookController::class, 'store'])->name('book.store');
    Route::put('/books/{book}', [BookController::class, 'update'])->name('book.update');
    Route::post('/books/{book}', [BookController::class, 'destroy'])->name('book.destroy');
});

require __DIR__.'/auth.php';
