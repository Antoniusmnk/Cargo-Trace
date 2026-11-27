<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

class NotificationService
{
    /**
     * Create and send an in-app notification to a user.
     */
    public function notifyUser(
        User $user,
        string $title,
        string $message,
        ?Shipment $shipment = null,
        string $type = 'STATUS_UPDATE'
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    /**
     * Notify customer when their shipment status changes.
     */
    public function notifyCustomerOnStatusChange(Shipment $shipment, string $oldStatus, string $newStatus): void
    {
        $customer = $shipment->customer ?? User::find($shipment->customer_id);

        if ($customer) {
            $this->notifyUser(
                $customer,
                "Status Kargo {$shipment->shipment_number} Diperbarui",
                "Status kargo Anda telah diperbarui dari {$oldStatus} menjadi {$newStatus}.",
                $shipment,
                'STATUS_UPDATE'
            );
        }
    }

    /**
     * Notify customer when a disruption exception is reported on their shipment.
     */
    public function notifyCustomerOnException(Shipment $shipment, ShipmentException $exception): void
    {
        $customer = $shipment->customer ?? User::find($shipment->customer_id);

        if ($customer) {
            $this->notifyUser(
                $customer,
                "Gangguan Kargo!: {$exception->exception_type}",
                "Kargo {$shipment->shipment_number} mengalami kendala: {$exception->description} (Severity: {$exception->severity}).",
                $shipment,
                'EXCEPTION_ALERT'
            );
        }
    }

    /**
     * Notify customer when a disruption exception has been resolved.
     */
    public function notifyCustomerOnExceptionResolved(Shipment $shipment, ShipmentException $exception): void
    {
        $customer = $shipment->customer ?? User::find($shipment->customer_id);

        if ($customer) {
            $this->notifyUser(
                $customer,
                "Gangguan Kargo Selesai: {$exception->exception_type}",
                "Kendala {$exception->exception_type} pada kargo {$shipment->shipment_number} telah diselesaikan.",
                $shipment,
                'EXCEPTION_ALERT'
            );
        }
    }
}
