<?php

use Beliven\Lockout\Facades\Lockout;
use Beliven\Lockout\Http\Controllers\UnlockController;
use Beliven\Lockout\Tests\Support\LockableModelStub;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

describe('UnlockController (unit)', function () {
    beforeEach(function () {
        // Ensure named route 'login' exists so redirect()->route('login') works
        Route::get('/login', fn () => 'login')->name('login');
    });

    it('calls unlock on the model when available and redirects to login', function () {
        $identifier = 'unit-locked@example.test';

        // Create a simple Eloquent model that exposes unlock()
        $model = new class extends LockableModelStub
        {
            public $locked_at;

            public $unlocked = false;

            public $saved = false;

            public $timestamps = false;

            public function unlock(array $options = [])
            {
                $this->unlocked = true;
            }

            public function save(array $options = [])
            {
                // Mark saved and return true to mimic Eloquent save behavior
                $this->saved = true;

                return true;
            }
        };

        // Mock the Lockout service and bind it into the container so the controller
        // resolves the mocked instance instead of the facade. This mirrors how the
        // listener and other code resolve the service via the container.
        $mockService = Mockery::mock(Beliven\Lockout\Lockout::class);
        $mockService->shouldReceive('consumeUnlockToken')->once()->with($identifier, 'valid-token')->andReturn(true);
        $mockService->shouldReceive('getLoginModel')->once()->with($identifier)->andReturn($model);
        // Expect the service to be asked to perform the unlock on the resolved model.
        $mockService->shouldReceive('unlockModel')->once()->with($model)->andReturn(null);
        app()->instance(Beliven\Lockout\Lockout::class, $mockService);

        $request = Request::create('/lockout/unlock', 'GET', ['identifier' => $identifier, 'token' => 'valid-token']);

        /** @var UnlockController $controller */
        $controller = app(UnlockController::class);
        $response = $controller->__invoke($request);

        // Controller should redirect to the named login route
        expect(method_exists($response, 'getStatusCode'))->toBeTrue();
        expect($response->getStatusCode())->toBe(302);

        // The unlock call is delegated to the Lockout service; mock expectations above verify it was invoked.
        expect(true)->toBeTrue();
    });

    it('redirects to login with error when model is not found', function () {
        $identifier = 'nonexistent@example.test';

        // Bind a mocked Lockout service that returns null so controller handles not-found flow.
        $mockService = Mockery::mock(Beliven\Lockout\Lockout::class);
        $mockService->shouldReceive('consumeUnlockToken')->once()->with($identifier, 'valid-token')->andReturn(true);
        $mockService->shouldReceive('getLoginModel')->once()->with($identifier)->andReturn(null);
        app()->instance(Beliven\Lockout\Lockout::class, $mockService);

        $request = Request::create('/lockout/unlock', 'GET', ['identifier' => $identifier, 'token' => 'valid-token']);

        /** @var UnlockController $controller */
        $controller = app(UnlockController::class);
        $response = $controller->__invoke($request);

        // Should redirect to login (withErrors in controller) — status 302
        expect($response->getStatusCode())->toBe(302);
    });

    it('does not unlock when the token is rejected', function () {
        $identifier = 'unit-locked@example.test';

        $mockService = Mockery::mock(Beliven\Lockout\Lockout::class);
        $mockService->shouldReceive('consumeUnlockToken')->once()->with($identifier, 'stale-token')->andReturn(false);
        $mockService->shouldNotReceive('getLoginModel');
        $mockService->shouldNotReceive('unlockModel');
        app()->instance(Beliven\Lockout\Lockout::class, $mockService);

        $request = Request::create('/lockout/unlock', 'GET', ['identifier' => $identifier, 'token' => 'stale-token']);

        $response = app(UnlockController::class)->__invoke($request);

        expect($response->getStatusCode())->toBe(302);
    });

    it('does not unlock when identifier or token are not strings', function () {
        $mockService = Mockery::mock(Beliven\Lockout\Lockout::class);
        $mockService->shouldNotReceive('consumeUnlockToken');
        $mockService->shouldNotReceive('unlockModel');
        app()->instance(Beliven\Lockout\Lockout::class, $mockService);

        $request = Request::create('/lockout/unlock', 'GET', ['identifier' => ['a', 'b'], 'token' => 'x']);

        $response = app(UnlockController::class)->__invoke($request);

        expect($response->getStatusCode())->toBe(302);
    });
});
