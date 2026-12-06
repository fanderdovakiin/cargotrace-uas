<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Shipment extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Menunggu Penjemputan',
        'picked_up' => 'Dijemput',
        'in_transit' => 'Dalam Perjalanan',
        'out_for_delivery' => 'Menuju Penerima',
        'delayed' => 'Terlambat',
        'delivered' => 'Terkirim',
        'cancelled' => 'Dibatalkan',
    ];

    public const SERVICE_TYPES = [
        'regular' => 'Reguler',
        'express' => 'Express',
        'cargo' => 'Kargo Darat',
    ];

    /** Status yang dianggap masih berjalan. */
    public const ACTIVE_STATUSES = ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delayed'];

    public const TERMINAL_STATUSES = ['delivered', 'cancelled'];

    protected $fillable = [
        'tracking_number', 'sender_name', 'sender_phone', 'receiver_name', 'receiver_phone',
        'item_description', 'weight_kg', 'quantity',
        'origin_location_id', 'destination_location_id', 'current_location_id',
        'status', 'service_type', 'carrier_id', 'picked_up_at', 'estimated_delivery_at', 'delivered_at',
        'customer_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'picked_up_at' => 'datetime',
            'estimated_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'weight_kg' => 'float',
            'quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $shipment): void {
            if (empty($shipment->tracking_number)) {
                $shipment->tracking_number = self::generateTrackingNumber();
            }
        });
    }

    public static function generateTrackingNumber(): string
    {
        do {
            $number = 'CTR-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (self::where('tracking_number', $number)->exists());

        return $number;
    }

    /* ------------------------------ Relations ------------------------------ */

    public function origin()
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function currentLocation()
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier()
    {
        return $this->belongsTo(Carrier::class);
    }

    public function trackingEvents()
    {
        return $this->hasMany(TrackingEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function latestEvent()
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('occurred_at');
    }

    public function exceptions()
    {
        return $this->hasMany(ShipmentException::class);
    }

    public function openExceptions()
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['open', 'in_progress']);
    }

    public function items()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /* ------------------------------ Scopes ------------------------------ */

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('status', 'delivered');
    }

    /**
     * Shipment terlambat (belum tiba, tapi ETA sudah lewat) ATAU
     * sudah tiba tapi melewati ETA (delivered late).
     */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where(function (Builder $q2): void {
                $q2->whereIn('status', self::ACTIVE_STATUSES)
                    ->whereNotNull('estimated_delivery_at')
                    ->where('estimated_delivery_at', '<', now())
                    ->where('status', '!=', 'delayed');
            })->orWhere(function (Builder $q2): void {
                $q2->where('status', 'delivered')
                    ->whereNotNull('delivered_at')
                    ->whereNotNull('estimated_delivery_at')
                    ->whereColumn('delivered_at', '>', 'estimated_delivery_at');
            })->orWhere('status', 'delayed');
        });
    }

    /* ------------------------------ ETA Logic ------------------------------ */

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    /**
     * Status keterlambatan yang dipakai di UI dan API.
     */
    public function lateState(): string
    {
        if ($this->status === 'delivered') {
            return $this->delivered_at && $this->estimated_delivery_at && $this->delivered_at->gt($this->estimated_delivery_at)
                ? 'delivered_late'
                : 'on_time';
        }

        if ($this->isTerminal()) {
            return 'on_time';
        }

        if ($this->status === 'delayed') {
            return 'delayed';
        }

        if ($this->estimated_delivery_at && $this->estimated_delivery_at->isPast()) {
            return 'overdue';
        }

        return 'on_time';
    }

    public function isLate(): bool
    {
        return in_array($this->lateState(), ['overdue', 'delayed', 'delivered_late'], true);
    }

    public function lateLabel(): string
    {
        return match ($this->lateState()) {
            'overdue' => 'Terlambat',
            'delayed' => 'Ditandai Terlambat',
            'delivered_late' => 'Tiba Terlambat',
            default => 'Tepat Waktu',
        };
    }

    /**
     * Selisih waktu relatif terhadap ETA, dibulatkan ke menit.
     * Positif = ETA masih di depan (sisa waktu), negatif = ETA sudah lewat (terlambat).
     * Patokan waktu: delivered_at bila sudah tiba, selain itu now().
     */
    public function etaDeltaMinutes(): ?int
    {
        if (! $this->estimated_delivery_at) {
            return null;
        }

        $reference = $this->delivered_at ?? now();

        return (int) round($reference->diffInMinutes($this->estimated_delivery_at, false));
    }

    /**
     * Estimasi sisa waktu dalam bahasa manusia: "3 hari 4 jam" atau "2 jam terlambat".
     */
    public function etaHuman(): string
    {
        $minutes = $this->etaDeltaMinutes();

        if ($minutes === null) {
            return 'Belum ditetapkan';
        }

        if ($this->isTerminal()) {
            $prefix = $this->isLate() ? 'Tiba terlambat ' : 'Tiba ';
            return $prefix.self::humanDuration(abs($minutes)).($this->isLate() ? '' : ' sebelum ETA');
        }

        if ($minutes < 0) {
            $prefix = $this->isLate() ? 'Terlambat ' : 'Sisa ';

            return $prefix.self::humanDuration(abs($minutes));
        }

        return 'Tepat waktu';
    }

    public static function humanDuration(int $minutes): string
    {
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        if ($days > 0) {
            return $days.' hari'.($hours > 0 ? ' '.$hours.' jam' : '');
        }

        if ($hours > 0) {
            return $hours.' jam'.($mins > 0 ? ' '.$mins.' menit' : '');
        }

        return max($mins, 1).' menit';
    }

    /**
     * Rekomendasi ETA baru saat terjadi exception (mis. cuaca buruk +2 hari).
     */
    public function extendEta(?Carbon $newEta = null): void
    {
        if ($newEta) {
            $this->estimated_delivery_at = $newEta;
            $this->save();

            return;
        }

        if ($this->estimated_delivery_at) {
            $this->estimated_delivery_at = $this->estimated_delivery_at->copy()->addHours(24);
            $this->save();
        }
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function serviceLabel(): string
    {
        return self::SERVICE_TYPES[$this->service_type] ?? ucfirst($this->service_type);
    }

    public function progressPercent(): int
    {
        return match (true) {
            $this->status === 'cancelled' => 0,
            $this->status === 'delivered' => 100,
            $this->status === 'out_for_delivery' => 85,
            $this->status === 'in_transit' => 55,
            $this->status === 'picked_up' => 25,
            $this->status === 'delayed' => 45,
            default => 5,
        };
    }

    /** Route untuk peta: titik asal, semua event tracking, titik tujuan. */
    public function routePoints(): array
    {
        $events = $this->relationLoaded('trackingEvents')
            ? $this->trackingEvents->sortBy('occurred_at')
            : $this->trackingEvents()->with('location')->oldest('occurred_at')->get();

        $points = [];

        if ($this->origin) {
            $points[] = [
                'lat' => $this->origin->latitude,
                'lng' => $this->origin->longitude,
                'label' => 'Asal: '.$this->origin->city,
                'kind' => 'origin',
            ];
        }

        foreach ($events as $event) {
            if ($event->location) {
                $points[] = [
                    'lat' => $event->location->latitude,
                    'lng' => $event->location->longitude,
                    'label' => $event->location->city.' — '.$event->description,
                    'kind' => 'event',
                    'time' => optional($event->occurred_at)->toDateTimeString(),
                ];
            }
        }

        if ($this->destination) {
            $points[] = [
                'lat' => $this->destination->latitude,
                'lng' => $this->destination->longitude,
                'label' => 'Tujuan: '.$this->destination->city,
                'kind' => 'destination',
            ];
        }

        return $points;
    }

    /* ------------------------------ Shipment Items Helpers ------------------------------ */

    /**
     * Calculate total quantity from all items.
     * Falls back to legacy quantity field if no items exist.
     */
    public function totalQuantity(): int
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->sum('quantity');
        }

        if ($this->items()->exists()) {
            return $this->items()->sum('quantity') ?: $this->quantity;
        }

        return $this->quantity;
    }

    /**
     * Calculate total weight from all items.
     * Falls back to legacy weight_kg field if no items exist.
     */
    public function totalWeight(): float
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->sum(fn($item) => $item->totalWeight());
        }

        if ($this->items()->exists()) {
            return $this->items()->get()->sum(fn($item) => $item->totalWeight()) ?: $this->weight_kg;
        }

        return $this->weight_kg;
    }

    /**
     * Check if shipment has detailed items.
     */
    public function hasDetailedItems(): bool
    {
        return $this->relationLoaded('items')
            ? $this->items->isNotEmpty()
            : $this->items()->exists();
    }
}
