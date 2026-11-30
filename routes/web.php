<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Web\AuditLogWebController;
use App\Http\Controllers\Web\CarrierWebController;
use App\Http\Controllers\Web\FleetMapWebController;
use App\Http\Controllers\Web\LocationWebController;
use App\Http\Controllers\Web\NotificationWebController;
use App\Http\Controllers\Web\ShipmentExceptionWebController;
use App\Http\Controllers\Web\ShipmentTrackingWebController;
use App\Http\Controllers\Web\ShipmentWebController;
use App\Services\DashboardAnalyticsService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application.
|
*/

// Landing Page
Route::get('/', function () {
    return view('landing');
})->name('home');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Authenticated Session & Smart Dashboard Redirection
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        $role = auth()->user()->role;

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'operator' => redirect()->route('operator.dashboard'),
            default => redirect()->route('customer.dashboard'),
        };
    })->name('dashboard');

    // In-App Notifications
    Route::post('/notifications/{notification}/read', [NotificationWebController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationWebController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Visual Interactive Timeline & Tracking Checkpoints
    Route::get('/shipments/{shipment}/tracking', [ShipmentTrackingWebController::class, 'show'])->name('shipments.tracking.show');
    Route::post('/shipments/{shipment}/tracking/checkpoints', [ShipmentTrackingWebController::class, 'addCheckpoint'])->name('shipments.tracking.checkpoint.store');

    // Exception Center & Disruption Management (Operator & Admin)
    Route::middleware('role:operator,admin')->group(function () {
        Route::get('/fleet-map', [FleetMapWebController::class, 'index'])->name('fleet-map.index');
        Route::get('/exceptions', [ShipmentExceptionWebController::class, 'index'])->name('exceptions.index');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentExceptionWebController::class, 'store'])->name('shipments.exceptions.store');
        Route::post('/exceptions/{exception}/resolve', [ShipmentExceptionWebController::class, 'resolve'])->name('exceptions.resolve');
    });
});

// Admin Route Group
Route::prefix('admin')
    ->as('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', function (DashboardAnalyticsService $analytics) {
            return view('dashboard.admin', [
                'metrics' => $analytics->getOverviewMetrics(),
                'statusDistribution' => $analytics->getStatusDistributionData(),
                'carrierData' => $analytics->getShipmentsByCarrierData(),
                'urgentShipments' => $analytics->getRecentUrgentShipments(),
            ]);
        })->name('dashboard');

        Route::get('/shipments', [ShipmentWebController::class, 'index'])->name('shipments');
        Route::post('/shipments', [ShipmentWebController::class, 'store'])->name('shipments.store');

        Route::get('/carriers', [CarrierWebController::class, 'index'])->name('carriers');
        Route::post('/carriers', [CarrierWebController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [CarrierWebController::class, 'update'])->name('carriers.update');
        Route::patch('/carriers/{carrier}/toggle-status', [CarrierWebController::class, 'toggleStatus'])->name('carriers.toggle-status');
        Route::delete('/carriers/{carrier}', [CarrierWebController::class, 'destroy'])->name('carriers.destroy');

        Route::get('/locations', [LocationWebController::class, 'index'])->name('locations');
        Route::post('/locations', [LocationWebController::class, 'store'])->name('locations.store');
        Route::put('/locations/{location}', [LocationWebController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [LocationWebController::class, 'destroy'])->name('locations.destroy');

        Route::get('/audit-logs', [AuditLogWebController::class, 'index'])->name('audit-logs');
    });

// Operator Route Group (Admin is also permitted)
Route::prefix('operator')
    ->as('operator.')
    ->middleware(['auth', 'role:operator,admin'])
    ->group(function () {
        Route::get('/dashboard', function (DashboardAnalyticsService $analytics) {
            return view('dashboard.operator', [
                'metrics' => $analytics->getOverviewMetrics(),
                'statusDistribution' => $analytics->getStatusDistributionData(),
                'carrierData' => $analytics->getShipmentsByCarrierData(),
                'urgentShipments' => $analytics->getRecentUrgentShipments(),
            ]);
        })->name('dashboard');

        Route::get('/shipments', [ShipmentWebController::class, 'index'])->name('shipments');
        Route::post('/shipments', [ShipmentWebController::class, 'store'])->name('shipments.store');

        Route::get('/carriers', [CarrierWebController::class, 'index'])->name('carriers');
        Route::get('/locations', [LocationWebController::class, 'index'])->name('locations');
    });

// Customer Route Group
Route::prefix('customer')
    ->as('customer.')
    ->middleware(['auth', 'role:customer'])
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('dashboard.customer');
        })->name('dashboard');

        Route::get('/shipments', [ShipmentWebController::class, 'index'])->name('shipments');

        Route::get('/quick-track', function (\Illuminate\Http\Request $request) {
            $query = trim((string) $request->input('search'));
            if (empty($query)) {
                return redirect()->route('customer.dashboard');
            }

            // 1. Cek apakah nomor resi/shipment persis sama dengan kargo milik customer yang sedang login
            $exactShipment = \App\Models\Shipment::where('customer_id', auth()->id())
                ->where('shipment_number', $query)
                ->first();

            if ($exactShipment) {
                return redirect()->route('shipments.tracking.show', $exactShipment);
            }

            // 2. Jika bukan nomor persis, alihkan ke daftar shipments dengan parameter pencarian
            return redirect()->route('customer.shipments', ['search' => $query]);
        })->name('quick_track');
    });
