<?php

use App\Http\Controllers\UploadController;
use App\Livewire\Insturen\Inbox;
use Illuminate\Support\Facades\Route;

// Eigenaar: werkpakket "Insturen en inbox".
Route::middleware('role:verslaggever')->prefix('insturen')->name('insturen.')->group(function () {
    Route::view('/', 'insturen.create')->name('create');
    Route::post('/items', [UploadController::class, 'storeSubmission'])->name('items.store');
    Route::get('/uploads/{key}', [UploadController::class, 'status'])->name('uploads.status');
    Route::patch('/uploads/{key}', [UploadController::class, 'chunk'])->name('uploads.chunk');
});

Route::middleware('role:regie')->prefix('regie')->name('regie.')->group(function () {
    Route::get('/inbox', Inbox::class)->name('inbox');
    Route::get('/inbox/bestand/{file}', [UploadController::class, 'show'])->name('inbox.file');
});
