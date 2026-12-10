<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\FeeCalculatorInterface;
use App\Services\Fee\ConfigurableFeeCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FeeCalculatorInterface::class, ConfigurableFeeCalculator::class);
    }

    public function boot(): void
    {
        //
    }
}
