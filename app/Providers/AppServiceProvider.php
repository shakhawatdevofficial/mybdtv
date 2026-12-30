<?php

namespace App\Providers;

use App\Support\DatabaseMailTransport;
use App\Support\HomeContent;
use App\Support\LiveChannels;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        Model::shouldBeStrict(! $isProduction);
        DB::prohibitDestructiveCommands($isProduction);
        URL::forceHttps($isProduction);

        Password::defaults(function () use ($isProduction): Password {
            $rule = Password::min(8)->max(255)->letters()->numbers();

            return $isProduction ? $rule->uncompromised() : $rule;
        });

        Mail::extend('database', fn () => DatabaseMailTransport::create(Mail::getFacadeRoot()));

        Queue::before(fn () => DatabaseMailTransport::forgetWhenSettingsChanged());

        HomeContent::forgetWhenChanged();
        LiveChannels::forgetWhenChanged();

        $this->configureRateLimiting();
    }

    /**
     * Many customers can share one ISP address, so limits by IP alone are generous.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(3)->by('email:'.hash('sha256', Str::lower($request->string('email')->toString()))),
        ]);

        RateLimiter::for('subscribe', fn (Request $request): array => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(3)->by('email:'.hash('sha256', Str::lower($request->string('email')->toString()))),
        ]);

        // Every ticket and reply also emails the admins.
        RateLimiter::for('support', fn (Request $request): array => [
            Limit::perMinute(5)->by('minute:'.$request->user()->id),
            Limit::perHour(30)->by('hour:'.$request->user()->id),
        ]);

        // Also stops trying out coupon codes.
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(20)->by($request->user()->id));

        RateLimiter::for('favorites', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()->id));

        // A channel asks for a piece of video every few seconds.
        RateLimiter::for('stream', fn (Request $request): Limit => Limit::perMinute(600)->by('stream:'.$request->user()->id));

        RateLimiter::for('payment-notification', fn (Request $request): Limit => Limit::perMinute(20)->by($request->path()));

        RateLimiter::for('account', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()->id));
    }
}
