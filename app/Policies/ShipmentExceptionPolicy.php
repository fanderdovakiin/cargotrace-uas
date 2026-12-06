<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    /**
     * Customer dapat melihat exception jika shipment miliknya.
     * Admin dan Operator dapat melihat semua exception.
     */
    public function view(User $user, ShipmentException $exception): bool
    {
        if ($user->canManage()) {
            return true;
        }

        $shipment = $exception->shipment;

        return $user->isCustomer() && $shipment && $shipment->customer_id === $user->id;
    }

    /**
     * Hanya Admin dan Operator yang dapat membuat exception.
     */
    public function create(User $user): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin dan Operator yang dapat mengupdate exception.
     */
    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->canManage();
    }
}
