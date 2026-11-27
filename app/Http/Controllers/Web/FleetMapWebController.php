<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FleetMapWebController extends Controller
{
    /**
     * Display the Global Fleet Visibility & Operational Map for Operators and Admins.
     */
    public function index(Request $request): View
    {
        if ($request->user()->isCustomer()) {
            abort(403, 'Akses Ditolak: Hanya Operator dan Admin yang dapat mengakses Global Fleet Map.');
        }

        $shipments = Shipment::with([
            'carrier',
            'origin',
            'destination',
            'latestTrackingEvent',
            'openExceptions',
        ])
            ->latest('updated_at')
            ->get();

        $fleetMarkers = [];

        foreach ($shipments as $shipment) {
            $activeLat = null;
            $activeLng = null;
            $locationName = null;

            // 1. Koordinat terkini dari checkpoint pelacakan
            if ($shipment->latestTrackingEvent && $shipment->latestTrackingEvent->latitude !== null && $shipment->latestTrackingEvent->longitude !== null) {
                $activeLat = (float) $shipment->latestTrackingEvent->latitude;
                $activeLng = (float) $shipment->latestTrackingEvent->longitude;
                $locationName = $shipment->latestTrackingEvent->location_name;
            }
            // 2. Koordinat dari pelabuhan asal (origin)
            elseif ($shipment->origin && $shipment->origin->latitude !== null && $shipment->origin->longitude !== null) {
                $activeLat = (float) $shipment->origin->latitude;
                $activeLng = (float) $shipment->origin->longitude;
                $locationName = $shipment->origin->name;
            }
            // 3. Koordinat dari tujuan (destination) jika telah selesai (delivered)
            elseif ($shipment->destination && $shipment->destination->latitude !== null && $shipment->destination->longitude !== null) {
                $activeLat = (float) $shipment->destination->latitude;
                $activeLng = (float) $shipment->destination->longitude;
                $locationName = $shipment->destination->name;
            }

            if ($activeLat === null || $activeLng === null) {
                continue;
            }

            // Tentukan status_level & pin_color
            $statusLevel = 'success'; // Hijau/Emerald
            $pinColor = '#10b981';

            if ($shipment->is_delayed && $shipment->delay_severity === 'HIGH') {
                $statusLevel = 'danger'; // Merah
                $pinColor = '#f43f5e';
            } elseif ($shipment->is_delayed) {
                $statusLevel = 'warning'; // Kuning/Amber
                $pinColor = '#f59e0b';
            } elseif ($shipment->current_status === 'DELIVERED') {
                $statusLevel = 'completed'; // Biru
                $pinColor = '#3b82f6';
            }

            $fleetMarkers[] = [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'cargo_type' => $shipment->cargo_type,
                'carrier' => $shipment->carrier?->name ?? 'N/A',
                'origin' => $shipment->origin?->name ?? 'N/A',
                'destination' => $shipment->destination?->name ?? 'N/A',
                'status' => $shipment->current_status,
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_hours' => $shipment->delay_hours,
                'delay_severity' => $shipment->delay_severity,
                'has_exceptions' => $shipment->openExceptions->count() > 0,
                'location_name' => $locationName,
                'status_level' => $statusLevel,
                'pin_color' => $pinColor,
                'lat' => $activeLat,
                'lng' => $activeLng,
                'tracking_url' => route('shipments.tracking.show', $shipment),
            ];
        }

        return view('dashboard.fleet-map', compact('fleetMarkers'));
    }
}
