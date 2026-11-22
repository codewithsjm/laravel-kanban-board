<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('boards', 'pages::boards')->name('boards');
    Route::livewire('boards/{board}', 'pages::board')->name('boards.show');
});

require __DIR__.'/settings.php';
