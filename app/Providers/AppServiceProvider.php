<?php
namespace App\Providers;
use App\Contracts\Payments\MellatGateway;use App\Contracts\Sms\SmsGateway;use App\Services\Payments\MellatSoapGateway;use App\Services\Sms\FarazSmsGateway;use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register():void{$this->app->bind(MellatGateway::class,MellatSoapGateway::class);$this->app->bind(SmsGateway::class,FarazSmsGateway::class);}
    public function boot():void{}
}
