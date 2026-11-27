<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherApiController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected WeatherService $weatherService
    ) {
    }

    /**
     * Get maritime weather forecast for a shipment.
     */
    public function show(Request $request, Shipment $shipment): JsonResponse
    {
        if ($request->user()->cannot('view', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki izin untuk melihat informasi cuaca kargo ini.',
            ], 403);
        }

        $weather = $this->weatherService->getWeatherForShipment($shipment);

        return response()->json([
            'success' => true,
            'message' => 'Data kondisi cuaca maritim kargo berhasil diambil.',
            'data' => [
                'shipment_id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
                'weather' => $weather,
            ],
        ], 200);
    }
}
