<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Services\ShipmentLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        private ShipmentLifecycleService $lifecycleService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::query()
            ->with(['shipment.origin', 'shipment.destination', 'reporter'])
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->severity));

        $exceptions = $query
            ->orderByRaw("case status when 'open' then 0 when 'in_progress' then 1 else 2 end")
            ->orderByDesc('reported_at')
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'open' => ShipmentException::where('status', 'open')->count(),
            'in_progress' => ShipmentException::where('status', 'in_progress')->count(),
            'resolved' => ShipmentException::where('status', 'resolved')->count(),
            'high' => ShipmentException::whereIn('status', ['open', 'in_progress'])->where('severity', 'high')->count(),
        ];

        return view('exceptions.index', compact('exceptions', 'summary'));
    }

    public function store(Request $request, \App\Models\Shipment $shipment): RedirectResponse
    {
        $this->authorize('createException', $shipment);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ShipmentException::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'severity' => ['required', Rule::in(array_keys(ShipmentException::SEVERITIES))],
            'extend_eta_hours' => ['nullable', 'integer', 'min:0', 'max:240'],
        ]);

        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'severity' => $data['severity'],
            'status' => 'open',
            'reported_at' => now(),
            'reported_by' => $request->user()->id,
        ]);

        // Exception berdampak pada ETA: perpanjang estimasi bila diminta.
        $hours = (int) ($data['extend_eta_hours'] ?? 0);
        if ($hours > 0 && $shipment->estimated_delivery_at) {
            $shipment->estimated_delivery_at = $shipment->estimated_delivery_at->copy()->addHours($hours);

            // Ubah ke status delayed hanya jika shipment masih aktif dan transisi valid
            if (in_array($shipment->status, ['pending', 'picked_up', 'in_transit', 'out_for_delivery'], true)) {
                try {
                    $this->lifecycleService->validateTransition($shipment->status, 'delayed');
                    $shipment->status = 'delayed';
                } catch (\Illuminate\Validation\ValidationException $e) {
                    // Jika transisi tidak valid (misal dari pending), skip perubahan status
                    // ETA tetap diperpanjang, tapi status tidak berubah
                }
            }

            $shipment->save();
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Exception dicatat dan tim operasional akan menindaklanjuti.');
    }

    public function update(Request $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ShipmentException::STATUSES))],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $exception->update([
            'status' => $data['status'],
            'resolution_notes' => $data['resolution_notes'] ?? $exception->resolution_notes,
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
            'resolved_by' => $data['status'] === 'resolved' ? $request->user()->id : null,
        ]);

        return back()->with('success', 'Status exception diperbarui menjadi '.$exception->fresh()->statusLabel().'.');
    }
}
