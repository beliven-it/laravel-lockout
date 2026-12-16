<?php

use Beliven\Lockout\Facades\Lockout;
use Beliven\Lockout\Http\Middleware\EnsureUserIsNotLocked;
use Beliven\Lockout\Listeners\RecordFailedLoginAttempt;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;

it('lets a request with a non-string identifier through to validation', function () {
    $request = Request::create('/login', 'POST', ['email' => ['a@example.test', 'b@example.test']]);

    $response = (new EnsureUserIsNotLocked)->handle($request, fn () => response('ok', 200));

    expect($response->getStatusCode())->toBe(200);
});

it('ignores failed attempts whose identifier is not a string', function () {
    Lockout::shouldReceive('getLoginField')->andReturn('email');
    Lockout::shouldReceive('attemptLockout')->never();

    (new RecordFailedLoginAttempt)->handle(new Failed('web', null, ['email' => ['a@example.test']]));
});
