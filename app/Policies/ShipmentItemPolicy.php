<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;

class ShipmentItemPolicy
{
    /**
     * Perform pre-authorization checks.
     * This handles class-level ability checks (when no model instance is provided).
     */
    public function before(User $user, string $ability): ?bool
    {
        // For class-level checks (update/delete on class, not instance)
        // Allow if user can manage, deny if customer
        if (in_array($ability, ['update', 'delete'])) {
            return $user->canManage() ? true : false;
        }

        // For other abilities, continue to specific method
        return null;
    }

    /**
     * Customer dapat melihat item dari shipment miliknya.
     * Admin dan Operator dapat melihat semua item.
     */
    public function view(User $user, ShipmentItem $item): bool
    {
        if ($user->canManage()) {
            return true;
        }

        return $user->isCustomer() && $item->shipment->customer_id === $user->id;
    }

    /**
     * Hanya Admin dan Operator yang dapat membuat item.
     */
    public function create(User $user, Shipment $shipment): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin dan Operator yang dapat mengupdate item.
     */
    public function update(User $user, ShipmentItem $item): bool
    {
        return $user->canManage();
    }

    /**
     * Hanya Admin dan Operator yang dapat menghapus item.
     */
    public function delete(User $user, ShipmentItem $item): bool
    {
        return $user->canManage();
    }
}
