<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Models\User;
use App\Services\Sms\AndroidGatewaySmsSender;
use App\Services\Sms\LogSmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, fn () => config('services.android_sms.driver') === 'android'
            ? AndroidGatewaySmsSender::fromConfig()
            : new LogSmsSender);
        $this->app->bind(AndroidGatewaySmsSender::class, fn () => AndroidGatewaySmsSender::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::model('member', User::class);

        RateLimiter::for('join', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('notifications', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
    }
}
