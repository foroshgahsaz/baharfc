<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\RecordingSmsSender;
use Tests\TestCase;

class OrderPaidSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->app->instance(SmsSender::class, new RecordingSmsSender);
    }

    public function test_order_paid_status_triggers_sms_to_recipient(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'number' => 'BH-1001',
            'status' => OrderStatus::PendingPayment,
            'recipient_phone' => '09121234567',
            'recipient_name' => 'تست',
            'province' => 'تهران',
            'city' => 'تهران',
            'address_line' => 'خیابان تست',
            'subtotal' => 100_000,
            'discount_total' => 0,
            'shipping_total' => 0,
            'total' => 100_000,
        ]);

        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

        $sms = $this->app->make(SmsSender::class);

        $this->assertTrue(
            count($sms->messages) > 0 || count($sms->patterns) > 0,
            'Expected an SMS when order becomes paid.',
        );

        if ($sms->messages !== []) {
            $this->assertStringContainsString('BH-1001', $sms->messages[0]['message']);
            $this->assertSame('09121234567', $sms->messages[0]['phone']);
        }
    }

    public function test_notify_paid_can_be_called_directly(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'number' => 'BH-2002',
            'status' => OrderStatus::Paid,
            'recipient_phone' => '09129876543',
            'recipient_name' => 'تست',
            'province' => 'تهران',
            'city' => 'تهران',
            'address_line' => 'خیابان تست',
            'subtotal' => 50_000,
            'discount_total' => 0,
            'shipping_total' => 0,
            'total' => 50_000,
            'paid_at' => now(),
        ]);

        app(OrderStatusNotificationService::class)->notifyPaid($order);

        $sms = $this->app->make(SmsSender::class);
        $this->assertNotEmpty($sms->messages);
    }
}
