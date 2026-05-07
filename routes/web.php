<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('ai-settings', 'pages::ai-settings')->name('ai-settings.index');
    Route::livewire('extension-tokens', 'pages::extension-tokens')->name('extension-tokens.index');
    Route::livewire('ai-logs', 'pages::ai-logs')->name('ai-logs.index');
});

require __DIR__.'/settings.php';
