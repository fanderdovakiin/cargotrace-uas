{{-- Shipment Items Section --}}
<div class="bg-white shadow rounded-lg p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold text-gray-800">Detail Barang</h2>
        @can('create', [App\Models\ShipmentItem::class, $shipment])
            <button onclick="openAddItemModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                + Tambah Item
            </button>
        @endcan
    </div>

    <div id="items-container">
        @if($shipment->items->isEmpty())
            <div class="text-gray-500 text-center py-8">
                <p>Belum ada item detail.</p>
                @if($shipment->item_description)
                    <p class="mt-2 text-sm">Deskripsi legacy: {{ $shipment->item_description }}</p>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Item</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Deskripsi</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Berat (kg)</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Berat</th>
                            @canany(['update', 'delete'], App\Models\ShipmentItem::class)
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($shipment->items as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $item->item_name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ Str::limit($item->item_description, 50) ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">{{ $item->quantity }}</td>
                                <td class="px-4 py-3 text-sm text-right text-gray-900">{{ number_format($item->weight_kg, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item->displayUnit() }}</td>
                                <td class="px-4 py-3 text-sm text-right font-medium text-gray-900">{{ number_format($item->totalWeight(), 2) }} kg</td>
                                @canany(['update', 'delete'], $item)
                                    <td class="px-4 py-3 text-sm text-center">
                                        <div class="flex justify-center space-x-2">
                                            @can('update', $item)
                                                <button onclick="openEditItemModal({{ $item->id }}, '{{ $item->item_name }}', '{{ $item->item_description }}', {{ $item->quantity }}, {{ $item->weight_kg }}, '{{ $item->unit }}')"
                                                    class="text-blue-600 hover:text-blue-800">
                                                    Edit
                                                </button>
                                            @endcan
                                            @can('delete', $item)
                                                <form action="{{ route('shipments.items.destroy', [$shipment, $item]) }}" method="POST" class="inline"
                                                    onsubmit="return confirm('Hapus item ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                @endcanany
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr class="font-semibold">
                            <td colspan="2" class="px-4 py-3 text-sm text-gray-700">Total</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-900">{{ $shipment->totalQuantity() }}</td>
                            <td colspan="2" class="px-4 py-3 text-sm text-gray-600"></td>
                            <td class="px-4 py-3 text-sm text-right text-gray-900">{{ number_format($shipment->totalWeight(), 2) }} kg</td>
                            @canany(['update', 'delete'], App\Models\ShipmentItem::class)
                                <td></td>
                            @endcanany
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah Item --}}
<div id="addItemModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Tambah Item Baru</h3>
            <button onclick="closeAddItemModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form action="{{ route('shipments.items.store', $shipment) }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Item *</label>
                    <input type="text" name="item_name" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="item_description" rows="2"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah *</label>
                        <input type="number" name="quantity" required min="1" value="1"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Berat (kg) *</label>
                        <input type="number" name="weight_kg" required min="0" step="0.01" value="1.00"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                    <input type="text" name="unit" placeholder="box, karton, unit..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" onclick="closeAddItemModal()"
                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Item --}}
<div id="editItemModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Edit Item</h3>
            <button onclick="closeEditItemModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="editItemForm" method="POST">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Item *</label>
                    <input type="text" id="edit_item_name" name="item_name" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea id="edit_item_description" name="item_description" rows="2"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah *</label>
                        <input type="number" id="edit_quantity" name="quantity" required min="1"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Berat (kg) *</label>
                        <input type="number" id="edit_weight_kg" name="weight_kg" required min="0" step="0.01"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                    <input type="text" id="edit_unit" name="unit" placeholder="box, karton, unit..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" onclick="closeEditItemModal()"
                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddItemModal() {
    document.getElementById('addItemModal').classList.remove('hidden');
}

function closeAddItemModal() {
    document.getElementById('addItemModal').classList.add('hidden');
}

function openEditItemModal(id, name, description, quantity, weight, unit) {
    document.getElementById('edit_item_name').value = name;
    document.getElementById('edit_item_description').value = description || '';
    document.getElementById('edit_quantity').value = quantity;
    document.getElementById('edit_weight_kg').value = weight;
    document.getElementById('edit_unit').value = unit || '';

    const form = document.getElementById('editItemForm');
    form.action = `/shipments/{{ $shipment->id }}/items/${id}`;

    document.getElementById('editItemModal').classList.remove('hidden');
}

function closeEditItemModal() {
    document.getElementById('editItemModal').classList.add('hidden');
}

// Close modals when clicking outside
document.getElementById('addItemModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeAddItemModal();
});

document.getElementById('editItemModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeEditItemModal();
});
</script>
