<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationWebController extends Controller
{
    /**
     * Display a listing of locations.
     */
    public function index(): View
    {
        $locations = Location::withCount(['originShipments', 'destinationShipments'])->orderBy('name')->get();

        return view('dashboard.locations', compact('locations'));
    }

    /**
     * Store a newly created location.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:port,airport,warehouse,hub'],
            'address' => ['nullable', 'string'],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'code.required' => 'Kode lokasi / UN LOCODE wajib diisi.',
            'code.unique' => 'Kode lokasi tersebut sudah terdaftar di sistem.',
            'name.required' => 'Nama pelabuhan / lokasi wajib diisi.',
            'city.required' => 'Kota lokasi wajib diisi.',
            'country.required' => 'Negara lokasi wajib diisi.',
            'latitude.required' => 'Koordinat latitude wajib diisi.',
            'longitude.required' => 'Koordinat longitude wajib diisi.',
        ]);

        Location::create($validated);

        return back()->with('success', 'Titik pelabuhan / lokasi baru berhasil ditambahkan.');
    }

    /**
     * Update the specified location.
     */
    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:port,airport,warehouse,hub'],
            'address' => ['nullable', 'string'],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'name.required' => 'Nama pelabuhan / lokasi wajib diisi.',
            'city.required' => 'Kota lokasi wajib diisi.',
            'country.required' => 'Negara lokasi wajib diisi.',
            'latitude.required' => 'Koordinat latitude wajib diisi.',
            'longitude.required' => 'Koordinat longitude wajib diisi.',
        ]);

        $location->update($validated);

        return back()->with('success', "Data titik lokasi {$location->name} ({$location->code}) berhasil diperbarui.");
    }

    /**
     * Delete location safely.
     */
    public function destroy(Location $location): RedirectResponse
    {
        $hasShipments = ($location->originShipments()->count() > 0) || ($location->destinationShipments()->count() > 0);

        if ($hasShipments) {
            return back()->with('error', "Pelabuhan/lokasi {$location->name} tidak dapat dihapus karena sudah terdaftar dalam rute pengiriman kargo.");
        }

        $locationName = $location->name;
        $location->delete();

        return back()->with('success', "Titik lokasi {$locationName} berhasil dihapus dari sistem.");
    }
}
