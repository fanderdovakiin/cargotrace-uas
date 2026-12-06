<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracking_number' => $this->tracking_number,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'service_type' => $this->service_type,
            'late' => $this->isLate(),
            'late_state' => $this->lateState(),
            'eta_human' => $this->etaHuman(),

            'sender' => [
                'name' => $this->sender_name,
                'phone' => $this->sender_phone,
            ],
            'receiver' => [
                'name' => $this->receiver_name,
                'phone' => $this->receiver_phone,
            ],
            'item' => [
                'description' => $this->item_description,
                'weight_kg' => $this->weight_kg,
                'quantity' => $this->quantity,
            ],

            'origin' => $this->whenLoaded('origin', fn () => [
                'id' => $this->origin->id,
                'code' => $this->origin->code,
                'city' => $this->origin->city,
                'latitude' => $this->origin->latitude,
                'longitude' => $this->origin->longitude,
            ]),
            'destination' => $this->whenLoaded('destination', fn () => [
                'id' => $this->destination->id,
                'code' => $this->destination->code,
                'city' => $this->destination->city,
                'latitude' => $this->destination->latitude,
                'longitude' => $this->destination->longitude,
            ]),
            'current_location' => $this->whenLoaded('currentLocation', fn () => $this->currentLocation ? [
                'id' => $this->currentLocation->id,
                'city' => $this->currentLocation->city,
                'latitude' => $this->currentLocation->latitude,
                'longitude' => $this->currentLocation->longitude,
            ] : null),

            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'estimated_delivery_at' => $this->estimated_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),

            'tracking_events' => $this->whenLoaded('trackingEvents', fn () => $this->trackingEvents->map(fn ($event) => [
                'id' => $event->id,
                'status' => $event->status,
                'description' => $event->description,
                'location' => $event->location?->city,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
            ])),
            'exceptions' => $this->whenLoaded('exceptions', fn () => $this->exceptions->map(fn ($exception) => [
                'id' => $exception->id,
                'type' => $exception->type,
                'title' => $exception->title,
                'severity' => $exception->severity,
                'status' => $exception->status,
                'reported_at' => $exception->reported_at?->toIso8601String(),
            ])),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
