<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Contracts\JadwalRepositoryInterface;
use App\Repositories\JadwalRepository;
use App\Repositories\Contracts\RombelMapelRepositoryInterface;
use App\Repositories\RombelMapelRepository;
use App\Repositories\Contracts\GenerateRuleSetRepositoryInterface;
use App\Repositories\GenerateRuleSetRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(JadwalRepositoryInterface::class, JadwalRepository::class);
        $this->app->bind(RombelMapelRepositoryInterface::class, RombelMapelRepository::class);
        $this->app->bind(GenerateRuleSetRepositoryInterface::class, GenerateRuleSetRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
