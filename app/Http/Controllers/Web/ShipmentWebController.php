<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentWebController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * Display a paginated list of shipments with search, filtering, and sorting.
     */
    public function index(Request $request): View
    {
        $shipments = $this->shipmentService->getPaginatedShipmentsForUser(
            $request->user(),
            $request->all(),
            10
        );

        $carriers = Carrier::where('status', 'active')->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('dashboard.shipments', compact('shipments', 'carriers', 'locations'));
    }
}
