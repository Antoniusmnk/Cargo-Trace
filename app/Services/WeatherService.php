<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Fetch weather data for given coordinates with caching and fallback.
     *
     * @return array<string, mixed>
     */
    public function getWeatherAtCoordinates(float $latitude, float $longitude): array
    {
        $cacheKey = 'weather_' . round($latitude, 2) . '_' . round($longitude, 2);

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout(5)
                    ->acceptJson()
                    ->get('https://api.open-meteo.com/v1/forecast', [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current_weather' => true,
                    ]);

                if ($response->successful()) {
                    $data = $response->json('current_weather');

                    return [
                        'available' => true,
                        'temperature' => $data['temperature'] ?? null,
                        'wind_speed' => $data['windspeed'] ?? null,
                        'weather_code' => $data['weathercode'] ?? 0,
                        'condition' => $this->mapWeatherCodeToString((int) ($data['weathercode'] ?? 0)),
                        'source' => 'Open-Meteo Maritime Forecast',
                        'retrieved_at' => now()->toIso8601String(),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning("Weather API lookup failed for Lat {$latitude}, Lng {$longitude}: " . $e->getMessage());
            }

            // Graceful fallback jika terjadi kegagalan atau timeout
            return [
                'available' => false,
                'temperature' => null,
                'wind_speed' => null,
                'weather_code' => null,
                'condition' => 'Weather data temporarily unavailable',
                'source' => 'Fallback System',
                'retrieved_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Map WMO Weather Code to human-readable maritime conditions.
     */
    public function mapWeatherCodeToString(int $code): string
    {
        return match ($code) {
            0 => 'Clear Sky',
            1, 2, 3 => 'Mainly Clear / Partly Cloudy',
            45, 48 => 'Foggy / Hazy',
            51, 53, 55 => 'Drizzle',
            61, 63, 65 => 'Rain',
            80, 81, 82 => 'Rain Showers',
            95, 96, 99 => 'Thunderstorm / Stormy Seas',
            default => 'Fair Weather',
        };
    }

    /**
     * Fetch weather data for a shipment based on its latest known position or route.
     *
     * @return array<string, mixed>
     */
    public function getWeatherForShipment(Shipment $shipment): array
    {
        $shipment->loadMissing(['latestTrackingEvent', 'destination', 'origin']);

        $latitude = null;
        $longitude = null;

        // Prioritas 1: Koordinat dari latestTrackingEvent
        if ($shipment->latestTrackingEvent && $shipment->latestTrackingEvent->latitude !== null && $shipment->latestTrackingEvent->longitude !== null) {
            $latitude = (float) $shipment->latestTrackingEvent->latitude;
            $longitude = (float) $shipment->latestTrackingEvent->longitude;
        }
        // Prioritas 2: Koordinat dari destination
        elseif ($shipment->destination && $shipment->destination->latitude !== null && $shipment->destination->longitude !== null) {
            $latitude = (float) $shipment->destination->latitude;
            $longitude = (float) $shipment->destination->longitude;
        }
        // Prioritas 3: Koordinat dari origin
        elseif ($shipment->origin && $shipment->origin->latitude !== null && $shipment->origin->longitude !== null) {
            $latitude = (float) $shipment->origin->latitude;
            $longitude = (float) $shipment->origin->longitude;
        }

        if ($latitude !== null && $longitude !== null) {
            return $this->getWeatherAtCoordinates($latitude, $longitude);
        }

        return [
            'available' => false,
            'temperature' => null,
            'wind_speed' => null,
            'weather_code' => null,
            'condition' => 'Weather data temporarily unavailable',
            'source' => 'Fallback System',
            'retrieved_at' => now()->toIso8601String(),
        ];
    }
}
