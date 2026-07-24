<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\GenerateRuleSetRepositoryInterface;
use App\Repositories\GenerateRuleSetRepository;

class SchedulerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository
        $this->app->bind(
            GenerateRuleSetRepositoryInterface::class,
            GenerateRuleSetRepository::class
        );

        // Bind config loader singleton
        $this->app->singleton('scheduler.config', function ($app) {
            return new class {
                public function getActiveConfig()
                {
                    $repo = app(GenerateRuleSetRepositoryInterface::class);
                    $ruleset = $repo->getActive();
                    return $ruleset ? $ruleset->toArray() : [];
                }
            };
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Migration publishing
        $this->publishes([
            __DIR__ . '/../Database/Migrations' => database_path('migrations'),
        ], 'scheduler-migrations');
    }
}
