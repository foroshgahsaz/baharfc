<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">درایور پیامک (فعال)</dt>
                    <dd class="mt-1 text-base text-gray-900 dark:text-white">
                        <code>{{ $smsDriver }}</code>
                        @if ($smsUsesIppanel)
                            <span class="mr-2 text-sm text-success-600">IPPanel فعال</span>
                        @elseif ($smsDriver === 'log')
                            <span class="mr-2 text-sm text-amber-600">(فقط لاگ — مناسب تست)</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">رویدادهای SMS</dt>
                    <dd class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                        OTP ورود: {{ $smsOtpEnabled ? 'فعال' : 'غیرفعال' }} —
                        پرداخت سفارش: {{ $smsOrderPaidEnabled ? 'فعال' : 'غیرفعال' }} —
                        ارسال سفارش: {{ $smsOrderShippedEnabled ? 'فعال' : 'غیرفعال' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">ایمیل (Mailer)</dt>
                    <dd class="mt-1 text-base text-gray-900 dark:text-white"><code>{{ $mailMailer }}</code></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">فرستنده ایمیل</dt>
                    <dd class="mt-1 text-base text-gray-900 dark:text-white">{{ $mailFrom }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-primary-200 bg-primary-50/50 p-6 text-sm text-gray-700 shadow-sm dark:border-primary-800 dark:bg-primary-950/30 dark:text-gray-300">
            <p class="font-medium text-gray-900 dark:text-white">ویرایش پیامک و پترن‌ها</p>
            <p class="mt-2">
                کلید API، خط ارسال، کد پترن OTP، پترن پرداخت موفق و ارسال سفارش را در
                <a href="{{ $shopSettingsUrl }}" class="text-primary-600 underline dark:text-primary-400">تنظیمات سایت → بخش تنظیمات پیامک</a>
                مدیریت کنید.
            </p>
        </div>
    </div>
</x-filament-panels::page>