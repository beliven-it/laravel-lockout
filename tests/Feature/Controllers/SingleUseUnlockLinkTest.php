<?php

use Beliven\Lockout\Facades\Lockout;
use Beliven\Lockout\Tests\Fixtures\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config()->set('lockout.cache_store', 'array');
    config()->set('auth.providers.users.model', User::class);
    Cache::store('array')->flush();

    Schema::dropIfExists('model_lockouts');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('email')->unique();
        $table->timestamps();
    });

    Schema::create('model_lockouts', function (Blueprint $table) {
        $table->id();
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->timestamp('locked_at')->nullable();
        $table->timestamp('unlocked_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->string('reason')->nullable();
        $table->json('meta')->nullable();
        $table->timestamps();
    });

    Route::get('/login', fn () => 'login')->name('login');

    Event::fake();

    $this->user = User::query()->create(['email' => 'locked@example.test']);
    $this->user->lock();
});

it('unlocks the account with a freshly issued link', function () {
    $this->get(Lockout::createUnlockUrl($this->user->email))
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    expect($this->user->hasActiveLock())->toBeFalse();
});

it('rejects a link that was already used', function () {
    $url = Lockout::createUnlockUrl($this->user->email);

    $this->get($url)->assertRedirect(route('login'));
    $this->user->lock();

    $this->get($url)->assertRedirect(route('login'))->assertSessionHasErrors();

    expect($this->user->hasActiveLock())->toBeTrue();
});

it('rejects an older link once a newer one has been issued', function () {
    $oldUrl = Lockout::createUnlockUrl($this->user->email);
    $newUrl = Lockout::createUnlockUrl($this->user->email);

    $this->get($oldUrl)->assertSessionHasErrors();
    expect($this->user->hasActiveLock())->toBeTrue();

    $this->flushSession();

    $this->get($newUrl)->assertSessionHasNoErrors();
    expect($this->user->hasActiveLock())->toBeFalse();
});

it('rejects a signed link without a token', function () {
    $url = URL::temporarySignedRoute('lockout.unlock', now()->addDay(), [
        'identifier' => $this->user->email,
    ]);

    $this->get($url)->assertSessionHasErrors();

    expect($this->user->hasActiveLock())->toBeTrue();
});

it('invalidates a pending link when the account is unlocked by other means', function () {
    $url = Lockout::createUnlockUrl($this->user->email);

    $this->user->unlock();
    $this->user->lock();

    $this->get($url)->assertSessionHasErrors();

    expect($this->user->hasActiveLock())->toBeTrue();
});
