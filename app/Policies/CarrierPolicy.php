<?php

namespace App\Policies;

use App\Models\Carrier;
use App\Models\User;

class CarrierPolicy
{
    /**
     * Admin dan Operator dapat melihat carrier.
     * Customer tidak boleh mengakses.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'operator']);
    }

    /**
     * Admin dan Operator dapat melihat detail carrier.
     */
    public function view(User $user, Carrier $carrier): bool
    {
        return in_array($user->role, ['admin', 'operator']);
    }

    /**
     * Hanya Admin yang dapat membuat carrier baru.
     */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya Admin yang dapat mengubah carrier.
     */
    public function update(User $user, Carrier $carrier): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya Admin yang dapat menghapus carrier.
     */
    public function delete(User $user, Carrier $carrier): bool
    {
        return $user->role === 'admin';
    }
}
