<?php

namespace App\Providers;

use App\Models\User;
use App\Services\PayWay\PayWay;
use App\Services\PayWay\SimulatedPayWay;
use App\Services\Telegram\TelegramProvider;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PayWay::class, fn (): PayWay => config('services.payway.simulate') && ! app()->isProduction()
            ? new SimulatedPayWay
            : new PayWay(
                config()->string('services.payway.url'),
                (string) config('services.payway.merchant_id'),
                (string) config('services.payway.api_key'),
                config('services.payway.callback_url'),
            ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Cancels unpaid orders on time while you develop.
        DevCommands::artisan('schedule:work', 'schedule');
        $this->configureAdminSite();

        Socialite::extend('telegram', fn () => Socialite::buildProvider(TelegramProvider::class, config('services.telegram')));

        Gate::define('admin', fn (User $user): bool => $user->is_admin);
    }

    /**
     * "composer dev" starts two sites: the shop on port 8000 and the admin on port 8001.
     */
    private function configureAdminSite(): void
    {
        $variables = [
            'APP_URL' => 'http://localhost:8001',
            'SHOP_ADMIN_SITE' => 'true',
            // Browsers share cookies between ports. With its own cookie, the admin site
            // keeps its own login, so you can be a customer in the shop at the same time.
            'SESSION_COOKIE' => 'phkay-beauty-admin-session',
        ];

        ServeCommand::$passthroughVariables = [...ServeCommand::$passthroughVariables, ...array_keys($variables)];

        $prefix = collect($variables)->map(fn (string $value, string $name): string => "{$name}={$value}")->implode(' ');

        DevCommands::artisan('serve --port=8000', 'shop');
        DevCommands::register("env {$prefix} php artisan serve --port=8001", 'admin');
        DevCommands::except('server'); // Replaced by the two above.
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
