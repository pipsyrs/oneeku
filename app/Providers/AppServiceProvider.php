<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(12));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('browse', fn (Request $request) => Limit::perMinute(90)->by($request->ip()));
        RateLimiter::for('livewire', fn (Request $request) => Limit::perMinute(180)->by($request->user()?->id ?? $request->ip()));

        // Route middleware does not run on Livewire updates unless it is listed here.
        Livewire::addPersistentMiddleware([AuthenticateSession::class, EnsureAccountIsActive::class]);
        Livewire::setUpdateRoute(fn ($handle, $path) => Route::post($path, $handle)->middleware(['web', 'throttle:livewire']));
    }
}
