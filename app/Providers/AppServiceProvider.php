<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\PaymentProof;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // Angka notifikasi di sidebar/header admin, tersedia di semua halaman admin.
        View::composer('layouts.admin', function ($view) {
            if (! auth()->check()) {
                return;
            }

            $view->with([
                'pendingOrdersCount' => Order::where('status', 'dipesan')->count(),
                'pendingPaymentsCount' => PaymentProof::where('status', 'menunggu')->count(),
                'readyPickupCount' => Order::where('status', 'siap_diambil')->count(),
            ]);
        });
    }
}