<?php

namespace Tests\Unit;

use App\Support\NominatimReverseGeocoder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NominatimReverseGeocoderTest extends TestCase
{
    public function test_maps_tehran_coordinates_to_province_city_and_address(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'خیابان ولیعصر، تهران، ایران',
                'address' => [
                    'road' => 'خیابان ولیعصر',
                    'suburb' => 'منطقه ۶',
                    'city' => 'تهران',
                    'state' => 'استان تهران',
                    'postcode' => '1234567890',
                    'country' => 'ایران',
                ],
            ], 200),
        ]);

        $result = app(NominatimReverseGeocoder::class)->reverse(35.6892, 51.389);

        $this->assertSame('تهران', $result['province']);
        $this->assertSame('تهران', $result['city']);
        $this->assertStringContainsString('ولیعصر', (string) $result['address_line']);
        $this->assertSame('1234567890', $result['postal_code']);
    }
}