<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Livewire\Auth\CustomerLogin;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Support\RecordingSmsSender;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(SmsSender::class, new RecordingSmsSender);
    }

    public function test_otp_service_sends_and_verifies_code(): void
    {
        Cache::flush();

        $sms = $this->app->make(SmsSender::class);
        $otp = $this->app->make(OtpService::class);

        $phone = $otp->send('09121234567');

        $this->assertSame('09121234567', $phone);
        $this->assertCount(1, $sms->messages);

        preg_match('/(\d{5})/', $sms->messages[0]['message'], $matches);
        $this->assertNotEmpty($matches[1]);

        $verified = $otp->verify($phone, $matches[1]);
        $this->assertSame($phone, $verified);
    }

    public function test_customer_can_login_with_otp_via_livewire(): void
    {
        Cache::flush();

        Livewire::test(CustomerLogin::class)
            ->set('phone', '09129876543')
            ->call('sendOtp')
            ->assertSet('otpSent', true)
            ->assertHasNoErrors();

        $sms = $this->app->make(SmsSender::class);
        preg_match('/(\d{5})/', $sms->messages[0]['message'], $matches);

        Livewire::test(CustomerLogin::class)
            ->set('phone', '09129876543')
            ->set('code', $matches[1])
            ->call('verifyOtp')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'phone' => '09129876543',
        ]);

        $user = User::query()->where('phone', '09129876543')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertFalse($user->is_admin);
    }
}
