<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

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
        JsonResponse::macro('withToast', function ($message, $severity = 'success', $summary = 'Notification') {
            $data = $this->getData(true);
            $data['toast'] = [
                'severity' => $severity,
                'summary' => $summary,
                'detail' => $message,
                'life' => 3000,
            ];
            $this->setData($data);
            return $this;
        });

        JsonResource::macro('withToast', function ($message, $severity = 'success', $summary = 'Notification') {
            return $this->additional([
                'toast' => [
                    'severity' => $severity,
                    'summary' => $summary,
                    'detail' => $message,
                    'life' => 3000,
                ]
            ]);
        });
    }
}
