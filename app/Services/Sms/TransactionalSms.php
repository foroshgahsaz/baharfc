<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Models\Order;
use App\Support\ShopSmsConfig;

class TransactionalSms
{
    public function __construct(
        private readonly SmsSender $sms,
    ) {}

    public function sendLoginOtp(string $phone, string $code, int $expiresMinutes): void
    {
        $config = ShopSmsConfig::resolve();

        if (! $config->otpEnabled) {
            return;
        }

        $siteName = ShopSettingDisplayName::resolve();

        if (filled($config->otpPatternCode)) {
            $this->sms->sendPattern($phone, $config->otpPatternCode, [
                $config->otpPatternParam => $code,
            ]);

            return;
        }

        $this->sms->send(
            $phone,
            "کد ورود {$siteName}: {$code}\nاین کد ".max(1, $expiresMinutes).' دقیقه اعتبار دارد.',
        );
    }

    public function notifyOrderPaid(Order $order): void
    {
        $config = ShopSmsConfig::resolve();

        if (! $config->orderPaidEnabled || blank($order->recipient_phone)) {
            return;
        }

        $siteName = ShopSettingDisplayName::resolve();

        if (filled($config->orderPaidPatternCode)) {
            $this->sms->sendPattern($order->recipient_phone, $config->orderPaidPatternCode, [
                $config->orderPaidParamOrder => $order->number,
                $config->orderPaidParamAmount => (string) number_format((int) $order->total),
            ]);

            return;
        }

        $this->sms->send(
            $order->recipient_phone,
            "{$siteName}: سفارش {$order->number} با موفقیت پرداخت شد. مبلغ ".number_format((int) $order->total).' تومان.',
        );
    }

    public function notifyOrderShipped(Order $order): void
    {
        $config = ShopSmsConfig::resolve();

        if (! $config->orderShippedEnabled || blank($order->recipient_phone)) {
            return;
        }

        $siteName = ShopSettingDisplayName::resolve();

        if (filled($config->orderShippedPatternCode)) {
            $this->sms->sendPattern($order->recipient_phone, $config->orderShippedPatternCode, [
                $config->orderShippedParamOrder => $order->number,
            ]);

            return;
        }

        $this->sms->send(
            $order->recipient_phone,
            "{$siteName}: سفارش {$order->number} ارسال شد. از خرید شما سپاسگزاریم.",
        );
    }
}
