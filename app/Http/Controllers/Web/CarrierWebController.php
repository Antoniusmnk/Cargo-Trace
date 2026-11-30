<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierWebController extends Controller
{
    /**
     * Display a listing of carriers.
     */
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();

        return view('dashboard.carriers', compact('carriers'));
    }

    /**
     * Store a newly created carrier.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,inactive'],
        ], [
            'code.required' => 'Kode operator kapal wajib diisi.',
            'code.unique' => 'Kode operator kapal sudah terdaftar di sistem.',
            'name.required' => 'Nama operator kapal wajib diisi.',
            'contact_email.email' => 'Format email kontak tidak valid.',
        ]);

        $validated['status'] = $validated['status'] ?? 'active';

        Carrier::create($validated);

        return back()->with('success', 'Operator kapal (carrier) berhasil ditambahkan ke dalam sistem.');
    }

    /**
     * Update the specified carrier.
     */
    public function update(Request $request, Carrier $carrier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'Nama operator kapal wajib diisi.',
            'contact_email.email' => 'Format email kontak tidak valid.',
        ]);

        $carrier->update($validated);

        return back()->with('success', "Data operator {$carrier->name} ({$carrier->code}) berhasil diperbarui.");
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Carrier $carrier): RedirectResponse
    {
        $newStatus = $carrier->status === 'active' ? 'inactive' : 'active';
        $carrier->update(['status' => $newStatus]);

        $statusText = $newStatus === 'active' ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Status operator {$carrier->name} berhasil {$statusText}.");
    }

    /**
     * Delete carrier safely.
     */
    public function destroy(Carrier $carrier): RedirectResponse
    {
        if ($carrier->shipments()->count() > 0) {
            return back()->with('error', "Operator {$carrier->name} tidak dapat dihapus karena memiliki riwayat pengiriman kargo aktif. Silakan gunakan tombol Nonaktifkan.");
        }

        $carrierName = $carrier->name;
        $carrier->delete();

        return back()->with('success', "Operator {$carrierName} berhasil dihapus dari sistem.");
    }
}
