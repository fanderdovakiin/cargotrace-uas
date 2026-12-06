<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service untuk mengelola tracking event dengan integritas data terjaga.
 * Memastikan event historis, chronological, dan konsisten dengan shipment.
 */
class TrackingService
{
    public function __construct(
        private ShipmentLifecycleService $lifecycleService
    ) {}

    /**
     * Tambahkan tracking event baru dan perbarui status shipment secara atomic.
     *
     * @param  array  $eventData ['status', 'location_id', 'description', 'occurred_at']
     * @return TrackingEvent
     *
     * @throws ValidationException
     */
    public function addTrackingEvent(Shipment $shipment, array $eventData, int $createdBy): TrackingEvent
    {
        // Validasi 1: Shipment belum dalam status terminal
        $this->lifecycleService->validateNotTerminal($shipment);

        // Validasi 2: Transisi status valid
        $newStatus = $eventData['status'];
        $this->lifecycleService->validateTransition($shipment->status, $newStatus);

        // Validasi 3: Timestamp chronological (tidak lebih awal dari event terakhir)
        $occurredAt = $eventData['occurred_at'] instanceof Carbon
            ? $eventData['occurred_at']
            : Carbon::parse($eventData['occurred_at']);

        $this->validateChronologicalOrder($shipment, $occurredAt);

        // Validasi 4: occurred_at tidak boleh di masa depan
        if ($occurredAt->isFuture()) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Waktu kejadian tidak boleh melewati waktu sekarang.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $eventData, $occurredAt, $newStatus, $createdBy) {
            // 1. Buat tracking event
            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'location_id' => $eventData['location_id'] ?? $shipment->current_location_id,
                'status' => $newStatus,
                'description' => $eventData['description'],
                'occurred_at' => $occurredAt,
                'created_by' => $createdBy,
            ]);

            // 2. Update shipment status dan metadata
            $updates = [
                'status' => $newStatus,
                'current_location_id' => $eventData['location_id'] ?? $shipment->current_location_id,
            ];

            // Set delivered_at untuk status delivered
            if ($newStatus === 'delivered') {
                $updates['delivered_at'] = $occurredAt;
            }

            // Set picked_up_at untuk status picked_up (hanya sekali)
            if ($newStatus === 'picked_up' && ! $shipment->picked_up_at) {
                $updates['picked_up_at'] = $occurredAt;
            }

            $shipment->update($updates);

            return $event;
        });
    }

    /**
     * Validasi bahwa event baru tidak lebih awal dari event terakhir yang tercatat.
     *
     * @throws ValidationException
     */
    private function validateChronologicalOrder(Shipment $shipment, Carbon $newOccurredAt): void
    {
        $latestEvent = $shipment->trackingEvents()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();

        if ($latestEvent && $latestEvent->occurred_at) {
            if ($newOccurredAt->lt($latestEvent->occurred_at)) {
                throw ValidationException::withMessages([
                    'occurred_at' => 'Waktu kejadian event baru ('.$newOccurredAt->format('Y-m-d H:i:s').') '
                        .'tidak boleh lebih awal dari event terakhir ('
                        .$latestEvent->occurred_at->format('Y-m-d H:i:s').').',
                ]);
            }
        }
    }

    /**
     * Buat tracking event pertama saat shipment dibuat (status pending).
     */
    public function createInitialEvent(Shipment $shipment, int $createdBy, string $source = 'web'): TrackingEvent
    {
        return TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $shipment->origin_location_id,
            'status' => 'pending',
            'description' => $source === 'api'
                ? 'Resi dibuat melalui REST API.'
                : 'Resi dibuat. Menunggu penjemputan kurir.',
            'occurred_at' => now(),
            'created_by' => $createdBy,
        ]);
    }
}
