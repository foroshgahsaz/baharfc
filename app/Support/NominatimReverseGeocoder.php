<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class NominatimReverseGeocoder
{
    private const ENDPOINT = 'https://nominatim.openstreetmap.org/reverse';

    /**
     * @return array{
     *   province: string|null,
     *   city: string|null,
     *   address_line: string|null,
     *   postal_code: string|null
     * }
     */
    public function reverse(float $latitude, float $longitude): array
    {
        $response = Http::timeout(12)
            ->withHeaders([
                'User-Agent' => config('app.name', 'BaharFC').' Address Geocoder',
                'Accept-Language' => 'fa,en',
            ])
            ->get(self::ENDPOINT, [
                'lat' => $latitude,
                'lon' => $longitude,
                'format' => 'json',
                'addressdetails' => 1,
                'zoom' => 18,
            ]);

        if (! $response->successful()) {
            return $this->emptyResult();
        }

        /** @var array<string, mixed>|null $payload */
        $payload = $response->json();
        if (! is_array($payload)) {
            return $this->emptyResult();
        }

        /** @var array<string, mixed> $address */
        $address = is_array($payload['address'] ?? null) ? $payload['address'] : [];

        $rawProvince = $this->firstString(
            $address['state'] ?? null,
            $address['province'] ?? null,
            $address['region'] ?? null,
        );

        $rawCity = $this->firstString(
            $address['city'] ?? null,
            $address['town'] ?? null,
            $address['village'] ?? null,
            $address['municipality'] ?? null,
            $address['county'] ?? null,
            $address['suburb'] ?? null,
        );

        $province = $this->matchProvince($rawProvince);
        $city = $this->matchCity($province, $rawCity, $address);

        $lineParts = array_filter([
            $this->pickString($address['road'] ?? null),
            $this->pickString($address['neighbourhood'] ?? $address['suburb'] ?? null),
            $this->pickString($address['district'] ?? null),
        ]);

        $addressLine = $lineParts !== []
            ? implode('، ', $lineParts)
            : $this->pickString($payload['display_name'] ?? null);

        $postalCode = $this->normalizePostalCode($this->pickString($address['postcode'] ?? null));

        return [
            'province' => $province,
            'city' => $city,
            'address_line' => $addressLine,
            'postal_code' => $postalCode,
        ];
    }

    /**
     * @return array{province: null, city: null, address_line: null, postal_code: null}
     */
    private function emptyResult(): array
    {
        return [
            'province' => null,
            'city' => null,
            'address_line' => null,
            'postal_code' => null,
        ];
    }

    private function matchProvince(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $needle = $this->normalizeName($raw);

        foreach (IranLocations::provinceNames() as $province) {
            $hay = $this->normalizeName($province);
            if ($needle === $hay || str_contains($needle, $hay) || str_contains($hay, $needle)) {
                return $province;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function matchCity(?string $province, ?string $rawCity, array $address): ?string
    {
        $candidates = [];

        if ($rawCity !== null && $rawCity !== '') {
            $candidates[] = $rawCity;
        }

        foreach (['city', 'town', 'village', 'municipality', 'county', 'suburb'] as $key) {
            $value = $this->pickString($address[$key] ?? null);
            if ($value !== null) {
                $candidates[] = $value;
            }
        }

        $candidates = array_values(array_unique($candidates));

        $cityLists = $province !== null
            ? [$province => IranLocations::citiesForProvince($province)]
            : IranLocations::provinces();

        foreach ($cityLists as $cities) {
            foreach ($candidates as $candidate) {
                foreach ($cities as $city) {
                    if ($this->namesMatch($candidate, $city)) {
                        return $city;
                    }
                }
            }
        }

        if ($province !== null) {
            $cities = IranLocations::citiesForProvince($province);
            if ($cities !== []) {
                return $cities[0];
            }
        }

        return null;
    }

    private function namesMatch(string $a, string $b): bool
    {
        $left = $this->normalizeName($a);
        $right = $this->normalizeName($b);

        if ($left === '' || $right === '') {
            return false;
        }

        return $left === $right || str_contains($left, $right) || str_contains($right, $left);
    }

    private function normalizeName(string $value): string
    {
        $value = Str::replace(['‌', 'ي', 'ك'], ['', 'ی', 'ک'], trim($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = preg_replace('/^(استان|استان\s+)/u', '', $value) ?? $value;
        $value = preg_replace('/\s*(province|ostan)$/iu', '', $value) ?? $value;

        return mb_strtolower($value);
    }

    private function normalizePostalCode(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) === 10 ? $digits : null;
    }

    private function pickString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function firstString(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            $picked = $this->pickString($value);
            if ($picked !== null) {
                return $picked;
            }
        }

        return null;
    }
}