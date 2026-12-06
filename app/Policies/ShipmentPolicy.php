<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Customer hanya dapat melihat shipment miliknya.
     * Admin dan Operator dapat melihat semua shipment.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->canManage()) {
            return true;
        }

        return $user->isCustomer() && $shipment->customer_id === $user->id;
    }

    /**
     * Hanya Admin dan Operator yang dapat membuat shipment.
     */
    public function create(User $user): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin dan Operator yang dapat mengupdate shipment.
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin yang dapat menghapus shipment.
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }

    /**
     * Hanya Admin dan Operator yang dapat menambahkan tracking event.
     */
    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin dan Operator yang dapat membuat exception.
     */
    public function createException(User $user, Shipment $shipment): bool
    {
        return $user->canManage();
    }
}
