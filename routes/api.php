<?php

use App\Http\Controllers\Api\GenerateReplyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['extension.token', 'throttle:extension-api'])->group(function () {
    Route::post('generate-reply', GenerateReplyController::class);
});
