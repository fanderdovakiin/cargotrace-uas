<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Carrier extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'email',
        'phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /* ------------------------------ Relations ------------------------------ */

    /**
     * Carrier memiliki banyak shipments.
     */
    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }

    /* ------------------------------ Scopes ------------------------------ */

    /**
     * Scope untuk carrier yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /* ------------------------------ Business Logic ------------------------------ */

    /**
     * Cek apakah carrier dapat dihapus (tidak digunakan oleh shipment).
     */
    public function canBeDeleted(): bool
    {
        return $this->shipments()->count() === 0;
    }

    /**
     * Label status aktif/nonaktif.
     */
    public function statusLabel(): string
    {
        return $this->is_active ? 'Aktif' : 'Nonaktif';
    }

    /**
     * Label status badge color.
     */
    public function statusBadgeClass(): string
    {
        return $this->is_active
            ? 'bg-green-100 text-green-800'
            : 'bg-gray-100 text-gray-800';
    }
}
