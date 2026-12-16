<?php

use Beliven\Lockout\Lockout;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config()->set('lockout.cache_store', 'array');
    config()->set('lockout.max_attempts', 3);
    Cache::store('array')->flush();

    Schema::dropIfExists('lockout_logs');
    Schema::create('lockout_logs', function (Blueprint $table) {
        $table->id();
        $table->nullableMorphs('model');
        $table->string('identifier')->index();
        $table->string('ip_address')->nullable();
        $table->text('user_agent')->nullable();
        $table->timestamp('attempted_at')->nullable();
    });

    Event::fake();
});

it('counts case and whitespace variants of an identifier against the same counter', function () {
    $service = app(Lockout::class);

    $service->attemptLockout('victim@example.test', (object) []);
    $service->attemptLockout('Victim@Example.test', (object) []);
    $locked = $service->attemptLockout(' VICTIM@EXAMPLE.TEST ', (object) []);

    expect($locked)->toBeTrue();
    expect($service->hasTooManyAttempts('ViCtIm@example.TEST'))->toBeTrue();
    expect($service->getAttempts('victim@example.test'))->toBe(3);
});

it('clears the counter for every variant of an identifier', function () {
    $service = app(Lockout::class);

    $service->incrementAttempts('VICTIM@example.test');
    expect($service->getAttempts('victim@example.test'))->toBe(1);

    $service->clearAttempts('victim@example.test');

    expect($service->getAttempts('Victim@Example.test'))->toBe(0);
});

it('stores the normalized identifier in the lockout log', function () {
    app(Lockout::class)->attemptLockout(' Victim@Example.TEST', (object) []);

    expect(DB::table('lockout_logs')->value('identifier'))->toBe('victim@example.test');
});
