<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarrierController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->orderBy('name')
            ->paginate(15);

        return view('carriers.index', compact('carriers'));
    }

    public function create()
    {
        $this->authorize('create', Carrier::class);

        return view('carriers.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Carrier::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Carrier::create($validated);

        return redirect()->route('carriers.index')
            ->with('success', 'Carrier berhasil ditambahkan.');
    }

    public function edit(Carrier $carrier)
    {
        $this->authorize('update', $carrier);

        return view('carriers.edit', compact('carrier'));
    }

    public function update(Request $request, Carrier $carrier)
    {
        $this->authorize('update', $carrier);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('carriers')->ignore($carrier->id)],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $carrier->update($validated);

        return redirect()->route('carriers.index')
            ->with('success', 'Carrier berhasil diperbarui.');
    }

    public function destroy(Carrier $carrier)
    {
        $this->authorize('delete', $carrier);

        if (! $carrier->canBeDeleted()) {
            return redirect()->route('carriers.index')
                ->with('error', 'Carrier tidak dapat dihapus karena masih digunakan oleh shipment.');
        }

        $carrier->delete();

        return redirect()->route('carriers.index')
            ->with('success', 'Carrier berhasil dihapus.');
    }
}
