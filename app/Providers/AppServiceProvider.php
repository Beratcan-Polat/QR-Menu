<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\IyzicoPaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function () {
            $gateway = config('services.payment.gateway', 'iyzico');
            $apiKey = config('services.iyzico.api_key');
            $secretKey = config('services.iyzico.secret_key');

            if ($gateway === 'iyzico' && filled($apiKey) && filled($secretKey)) {
                return new IyzicoPaymentGateway();
            }

            return new FakePaymentGateway();
        });
    }

    public function boot(): void
    {
        RateLimiter::for('table-join', function (Request $request) {
            return Limit::perMinute(15)->by($request->ip() ?: 'guest');
        });

        RateLimiter::for('table-order', function (Request $request) {
            $key = $request->cookie('guest_token') ?: ($request->ip() ?: 'guest');

            return Limit::perMinute(20)->by($key);
        });
    }
}
