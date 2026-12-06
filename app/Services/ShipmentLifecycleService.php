<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Validation\ValidationException;

/**
 * Service untuk mengelola lifecycle dan validasi transisi status shipment.
 * Memastikan perpindahan status mengikuti aturan bisnis yang benar.
 */
class ShipmentLifecycleService
{
    /**
     * Aturan transisi status yang valid.
     * Key = status saat ini, Value = array status yang boleh dituju.
     */
    private const VALID_TRANSITIONS = [
        'pending' => ['picked_up', 'cancelled'],
        'picked_up' => ['in_transit', 'cancelled'],
        'in_transit' => ['out_for_delivery', 'delayed', 'cancelled'],
        'out_for_delivery' => ['delivered', 'delayed', 'cancelled'],
        'delayed' => ['in_transit', 'out_for_delivery', 'delivered', 'cancelled'],
        'delivered' => [], // Status terminal: tidak bisa pindah ke mana-mana
        'cancelled' => [], // Status terminal: tidak bisa pindah ke mana-mana
    ];

    /**
     * Validasi apakah transisi dari status lama ke status baru diperbolehkan.
     *
     * @throws ValidationException
     */
    public function validateTransition(string $fromStatus, string $toStatus): void
    {
        // Status sama = tidak ada transisi, boleh
        if ($fromStatus === $toStatus) {
            return;
        }

        // Cek apakah status baru valid
        if (! array_key_exists($toStatus, Shipment::STATUSES)) {
            throw ValidationException::withMessages([
                'status' => "Status '{$toStatus}' tidak valid.",
            ]);
        }

        // Cek apakah status saat ini ada dalam aturan transisi
        if (! isset(self::VALID_TRANSITIONS[$fromStatus])) {
            throw ValidationException::withMessages([
                'status' => "Status awal '{$fromStatus}' tidak dikenali.",
            ]);
        }

        // Cek apakah transisi diperbolehkan
        $allowedTargets = self::VALID_TRANSITIONS[$fromStatus];

        if (! in_array($toStatus, $allowedTargets, true)) {
            $currentLabel = Shipment::STATUSES[$fromStatus] ?? $fromStatus;
            $targetLabel = Shipment::STATUSES[$toStatus] ?? $toStatus;

            throw ValidationException::withMessages([
                'status' => "Tidak dapat mengubah status dari '{$currentLabel}' menjadi '{$targetLabel}'. "
                    .'Perpindahan status ini tidak diizinkan oleh aturan bisnis.',
            ]);
        }
    }

    /**
     * Cek apakah shipment dalam status terminal (delivered atau cancelled).
     */
    public function isTerminalStatus(string $status): bool
    {
        return in_array($status, Shipment::TERMINAL_STATUSES, true);
    }

    /**
     * Dapatkan daftar status yang valid untuk transisi dari status saat ini.
     */
    public function getValidNextStatuses(string $currentStatus): array
    {
        return self::VALID_TRANSITIONS[$currentStatus] ?? [];
    }

    /**
     * Validasi apakah shipment masih bisa diubah (belum dalam status terminal).
     *
     * @throws ValidationException
     */
    public function validateNotTerminal(Shipment $shipment): void
    {
        if ($this->isTerminalStatus($shipment->status)) {
            $label = Shipment::STATUSES[$shipment->status] ?? $shipment->status;

            throw ValidationException::withMessages([
                'status' => "Shipment dengan status '{$label}' tidak dapat diubah lagi. "
                    .'Status ini bersifat final.',
            ]);
        }
    }
}
