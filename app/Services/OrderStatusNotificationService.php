<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\SmsDeliveryException;
use App\Mail\OrderPaid;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Services\Sms\TransactionalSms;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderStatusNotificationService
{
    public function __construct(
        private readonly TransactionalSms $transactionalSms,
    ) {}

    public function notifyIfNeeded(Order $order, ?OrderStatus $previous): void
    {
        if ($previous === $order->status) {
            return;
        }

        match ($order->status) {
            OrderStatus::Paid => $this->notifyPaid($order),
            OrderStatus::Shipped => $this->notifyShipped($order),
            default => null,
        };
    }

    public function notifyPaid(Order $order): void
    {
        try {
            $this->transactionalSms->notifyOrderPaid($order);
        } catch (SmsDeliveryException $exception) {
            Log::warning('Order paid SMS failed', [
                'order_id' => $order->id,
                'message' => $exception->getMessage(),
            ]);
        }

        $email = $order->user?->email;
        if (filled($email)) {
            Mail::to($email)->send(new OrderPaid($order));
        }
    }

    public function notifyShipped(Order $order): void
    {
        try {
            $this->transactionalSms->notifyOrderShipped($order);
        } catch (SmsDeliveryException $exception) {
            Log::warning('Order shipped SMS failed', [
                'order_id' => $order->id,
                'message' => $exception->getMessage(),
            ]);
        }

        $email = $order->user?->email;
        if (filled($email)) {
            Mail::to($email)->send(new OrderShipped($order));
        }
    }
}
