<?php

use App\Http\Controllers\Api\Auth\ApiAuthController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use App\Http\Controllers\Api\WeatherApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// Apply 60 requests per minute throttle on public/API endpoints
Route::middleware('throttle:60,1')->group(function () {
    // Public Authentication Endpoints
    Route::post('/register', [ApiAuthController::class, 'register']);
    Route::post('/login', [ApiAuthController::class, 'login'])->middleware('throttle:login');

    // Protected Endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [ApiAuthController::class, 'logout']);
        Route::get('/user', [ApiAuthController::class, 'user']);

        // Master Data: Carriers
        Route::get('/carriers', [CarrierApiController::class, 'index']);
        Route::post('/carriers', [CarrierApiController::class, 'store']);

        // Master Data: Locations
        Route::get('/locations', [LocationApiController::class, 'index']);
        Route::post('/locations', [LocationApiController::class, 'store']);

        // Shipments Resource
        Route::get('/shipments', [ShipmentApiController::class, 'index']);
        Route::post('/shipments', [ShipmentApiController::class, 'store']);
        Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
        Route::put('/shipments/{id}', [ShipmentApiController::class, 'update']);
        Route::patch('/shipments/{id}', [ShipmentApiController::class, 'update']);
        Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

        // Tracking & Milestone Events
        Route::get('/shipments/{shipment}/tracking', [TrackingApiController::class, 'index'])->name('api.shipments.tracking.index');
        Route::post('/shipments/{shipment}/tracking', [TrackingApiController::class, 'store'])->name('api.shipments.tracking.store');

        // Exceptions & Delay Management
        Route::get('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'indexForShipment'])->name('api.shipments.exceptions.index');
        Route::post('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'store'])->name('api.shipments.exceptions.store');
        Route::get('/exceptions', [ExceptionApiController::class, 'indexAll'])->name('api.exceptions.index');
        Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update'])->name('api.exceptions.update');
        Route::post('/shipments/{shipment}/recalculate-eta', [ExceptionApiController::class, 'recalculateEta'])->name('api.shipments.recalculate-eta');

        // Maritime Weather Forecast
        Route::get('/shipments/{shipment}/weather', [WeatherApiController::class, 'show'])->name('api.shipments.weather');

        // In-App Notifications
        Route::get('/notifications', function (\Illuminate\Http\Request $request) {
            return response()->json([
                'success' => true,
                'message' => 'Daftar notifikasi pengguna berhasil diambil.',
                'data' => $request->user()->notifications()->take(20)->get(),
                'unread_count' => $request->user()->notifications()->unread()->count(),
            ]);
        })->name('api.notifications.index');

        Route::post('/notifications/{notification}/read', function (\Illuminate\Http\Request $request, \App\Models\Notification $notification) {
            if ($notification->user_id !== $request->user()->id) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }
            $notification->markAsRead();
            return response()->json(['success' => true, 'message' => 'Notifikasi ditandai telah dibaca.']);
        })->name('api.notifications.read');

        // Audit Logs (Admin Only)
        Route::get('/audit-logs', function (\Illuminate\Http\Request $request) {
            if (! $request->user()->isAdmin()) {
                return response()->json(['success' => false, 'message' => 'Akses Ditolak: Hanya Administrator.'], 403);
            }
            return response()->json([
                'success' => true,
                'message' => 'Daftar audit logs berhasil diambil.',
                'data' => \App\Models\AuditLog::with('user')->latest('created_at')->paginate(15),
            ]);
        })->name('api.audit-logs.index');
    });
});
