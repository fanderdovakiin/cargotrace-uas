<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentException extends Model
{
    use HasFactory;

    protected $table = 'exceptions';

    public const TYPES = [
        'weather' => 'Cuaca Buruk',
        'customs' => 'Tertahan Bea Cukai',
        'damaged' => 'Barang Rusak',
        'address' => 'Alamat Tidak Ditemukan',
        'vehicle_breakdown' => 'Kendaraan Rusak',
        'other' => 'Lainnya',
    ];

    public const SEVERITIES = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
    ];

    public const STATUSES = [
        'open' => 'Terbuka',
        'in_progress' => 'Ditangani',
        'resolved' => 'Selesai',
    ];

    protected $fillable = [
        'shipment_id', 'type', 'title', 'description', 'severity', 'status',
        'reported_at', 'resolved_at', 'resolution_notes', 'reported_by', 'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status !== 'resolved';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? ucfirst($this->severity);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
