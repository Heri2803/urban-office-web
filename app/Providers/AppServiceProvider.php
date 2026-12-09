<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Models\Transaction;
use App\Observers\TransactionObserver;
use Illuminate\Support\Facades\Blade;
use App\Services\FeatureMaintenanceService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Contracts\NotarisRepositoryInterface::class,
            \App\Repositories\Eloquent\NotarisRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        $this->app->make('hash')->extend('bcrypt', function ($app) {
            return new \App\Hashing\CompatibleBcryptHasher($app['config']['hashing.bcrypt'] ?? []);
        });

        // =========================================================
        // BLADE DIRECTIVE: @maintenance('feature_key')
        // =========================================================
        \Illuminate\Support\Facades\Blade::if('maintenance', function (string $featureKey) {
            return app(\App\Services\FeatureMaintenanceService::class)->isFeatureInMaintenance($featureKey);
        });

        // =========================================================
        // OBSERVER REGISTRATION
        // =========================================================

        // Auto-generate invoice saat transaksi baru dibuat
        Transaction::observe(TransactionObserver::class);

        // =========================================================
        // HTTPS / NGROK DETECTION (Only when not in CLI)
        // =========================================================
        if (!$this->app->runningInConsole()) {
            // Deteksi otomatis HTTPS dari Ngrok
            if ($this->app->environment('local')) {
                if (request()->header('X-Forwarded-Proto') === 'https' ||
                    request()->header('X-Forwarded-Ssl') === 'on') {
                    URL::forceScheme('https');
                }
            }

            // Force HTTPS untuk semua kecuali localhost langsung
            if (!request()->is('localhost*') && !request()->is('127.0.0.1*')) {
                if (isset($_SERVER['HTTPS']) ||
                    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) {
                    URL::forceScheme('https');
                }
            }
        }
    }
}
