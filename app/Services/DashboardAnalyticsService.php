<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Database\Eloquent\Collection;

class DashboardAnalyticsService
{
    /**
     * Get high-level operational overview metrics from the live database.
     *
     * @return array<string, mixed>
     */
    public function getOverviewMetrics(): array
    {
        $totalShipments = Shipment::count();
        $inTransit = Shipment::where('current_status', 'IN_TRANSIT')->count();
        $delivered = Shipment::where('current_status', 'DELIVERED')->count();
        $delayed = Shipment::where('is_delayed', true)->count();
        $openExceptions = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])->count();
        $onTimeRate = $totalShipments > 0
            ? round((($totalShipments - $delayed) / $totalShipments) * 100, 1)
            : 100.0;
        $activeCarriersCount = Carrier::where('status', 'active')->count();
        $totalLocationsCount = Location::count();

        return [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
            'on_time_rate' => $onTimeRate,
            'active_carriers_count' => $activeCarriersCount,
            'total_locations_count' => $totalLocationsCount,
        ];
    }

    /**
     * Get distribution count across the 5 linear lifecycle statuses for Chart.js.
     *
     * @return array<string, mixed>
     */
    public function getStatusDistributionData(): array
    {
        $countCreated = Shipment::where('current_status', 'CREATED')->count();
        $countBooked = Shipment::where('current_status', 'BOOKED')->count();
        $countPickedUp = Shipment::where('current_status', 'PICKED_UP')->count();
        $countInTransit = Shipment::where('current_status', 'IN_TRANSIT')->count();
        $countDelivered = Shipment::where('current_status', 'DELIVERED')->count();

        return [
            'labels' => ['Created', 'Booked', 'Picked Up', 'In Transit', 'Delivered'],
            'data' => [$countCreated, $countBooked, $countPickedUp, $countInTransit, $countDelivered],
            'colors' => ['#64748b', '#38bdf8', '#818cf8', '#f59e0b', '#10b981'],
        ];
    }

    /**
     * Get shipment volume grouped by carrier for Chart.js bar chart.
     *
     * @return array<string, mixed>
     */
    public function getShipmentsByCarrierData(): array
    {
        $carriers = Carrier::withCount('shipments')
            ->orderByDesc('shipments_count')
            ->get();

        return [
            'labels' => $carriers->pluck('name')->toArray(),
            'data' => $carriers->pluck('shipments_count')->toArray(),
        ];
    }

    /**
     * Get recent delayed or disrupted shipments requiring urgent operational attention.
     *
     * @return Collection<int, Shipment>
     */
    public function getRecentUrgentShipments(int $limit = 5): Collection
    {
        return Shipment::with(['carrier', 'origin', 'destination', 'openExceptions'])
            ->where(function ($query) {
                $query->where('is_delayed', true)
                    ->orWhereHas('openExceptions');
            })
            ->latest('updated_at')
            ->take($limit)
            ->get();
    }
}
