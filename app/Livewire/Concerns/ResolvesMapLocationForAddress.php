<?php

namespace App\Livewire\Concerns;

use App\Support\NominatimReverseGeocoder;

trait ResolvesMapLocationForAddress
{
    public function resolveMapLocation(float $latitude, float $longitude, NominatimReverseGeocoder $geocoder): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;

        $result = $geocoder->reverse($latitude, $longitude);

        if (filled($result['province'] ?? null)) {
            $this->province = (string) $result['province'];
        }

        if (filled($result['city'] ?? null)) {
            $this->city = (string) $result['city'];
        }

        if (filled($result['address_line'] ?? null)) {
            $this->addressLine = (string) $result['address_line'];
        }

        if (filled($result['postal_code'] ?? null)) {
            $this->postalCode = (string) $result['postal_code'];
        }
    }
}
