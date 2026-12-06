<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:30'],
        ]);

        $number = strtoupper(trim($data['tracking_number']));

        $exists = Shipment::where('tracking_number', $number)->exists();

        if (! $exists) {
            return back()
                ->withInput()
                ->withErrors(['tracking_number' => 'Nomor resi '.$number.' tidak ditemukan. Periksa kembali.']);
        }

        return redirect()->route('track.show', $number);
    }

    public function show(string $trackingNumber): View
    {
        $shipment = Shipment::query()
            ->where('tracking_number', strtoupper($trackingNumber))
            ->with(['origin', 'destination', 'currentLocation', 'trackingEvents.location'])
            ->firstOrFail();

        return view('public.track', compact('shipment'));
    }
}
