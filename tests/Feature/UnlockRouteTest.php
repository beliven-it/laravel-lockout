<?php

use Illuminate\Support\Facades\Route;

it('registers the unlock route with session and signature middleware', function () {
    $middleware = Route::getRoutes()->getByName('lockout.unlock')->gatherMiddleware();

    expect($middleware)->toContain('web')->toContain('signed');
});
