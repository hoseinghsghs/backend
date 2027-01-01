<?php
namespace App\Providers;
use App\Contracts\Payments\MellatGateway;
use App\Services\Payments\MellatSoapGateway;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register(): void { $this->app->bind(MellatGateway::class,MellatSoapGateway::class); }
    public function boot(): void {}
}
