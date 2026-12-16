<?php

use Beliven\Lockout\Http\Controllers\UnlockController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'signed'])->get('/lockout/unlock', UnlockController::class)->name('lockout.unlock');
