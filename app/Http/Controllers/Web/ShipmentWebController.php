<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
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
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return view('dashboard.shipments', compact('shipments', 'carriers', 'locations', 'customers'));
    }

    /**
     * Store a newly created shipment from the web modal form.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! ($request->user()->isAdmin() || $request->user()->isOperator())) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk membuat pengiriman kargo baru.');
        }

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'exists:locations,id', 'different:origin_id'],
            'cargo_type' => ['required', 'string', 'max:255'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'notes' => ['nullable', 'string'],
            // Manifest item
            'item_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'volume_cbm' => ['required', 'numeric', 'min:0'],
            'package_type' => ['required', 'string', 'max:100'],
            'hs_code' => ['nullable', 'string', 'max:50'],
        ], [
            'customer_id.required' => 'Customer pemilik kargo wajib dipilih.',
            'carrier_id.required' => 'Operator kapal (carrier) wajib dipilih.',
            'origin_id.required' => 'Pelabuhan asal wajib dipilih.',
            'destination_id.required' => 'Pelabuhan tujuan wajib dipilih.',
            'destination_id.different' => 'Pelabuhan tujuan harus berbeda dengan pelabuhan asal.',
            'cargo_type.required' => 'Jenis kargo wajib diisi.',
            'expected_departure.required' => 'Jadwal keberangkatan (ETD) wajib diisi.',
            'expected_arrival.required' => 'Estimasi tiba (ETA) wajib diisi.',
            'expected_arrival.after' => 'Estimasi tiba harus setelah jadwal keberangkatan.',
            'item_name.required' => 'Nama barang kargo pada manifest wajib diisi.',
            'quantity.required' => 'Jumlah kuantitas barang wajib diisi.',
            'weight_kg.required' => 'Berat barang wajib diisi.',
            'volume_cbm.required' => 'Volume barang wajib diisi.',
            'package_type.required' => 'Tipe kemasan barang wajib diisi.',
        ]);

        $itemData = [
            'item_name' => $validated['item_name'],
            'quantity' => (int) $validated['quantity'],
            'weight_kg' => (float) $validated['weight_kg'],
            'volume_cbm' => (float) $validated['volume_cbm'],
            'package_type' => $validated['package_type'],
            'hs_code' => $validated['hs_code'] ?? null,
        ];

        $shipmentData = [
            'customer_id' => $validated['customer_id'],
            'carrier_id' => $validated['carrier_id'],
            'origin_id' => $validated['origin_id'],
            'destination_id' => $validated['destination_id'],
            'cargo_type' => $validated['cargo_type'],
            'expected_departure' => $validated['expected_departure'],
            'expected_arrival' => $validated['expected_arrival'],
            'notes' => $validated['notes'] ?? null,
        ];

        $shipment = $this->shipmentService->createShipment($shipmentData, [$itemData]);

        return back()->with('success', "Pengiriman kargo baru dengan nomor resi {$shipment->shipment_number} berhasil dibuat!");
    }
}
