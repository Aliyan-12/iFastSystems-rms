<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DistanceService
{
    private $apiKey;
    private $baseUrl = 'https://maps.googleapis.com/maps/api/distancematrix/json';

    public function __construct()
    {
        $this->apiKey = config('services.google.distance_matrix_api_key');
        
        // Log API key status (without exposing the key)
        if (empty($this->apiKey)) {
            Log::warning('Google Distance Matrix API key not configured. System will use Haversine formula fallback.');
        } else {
            Log::info('Google Distance Matrix API key configured successfully.');
        }
    }

    /**
     * Calculate distance between multiple origins and destinations using Google Distance Matrix API
     *
     * @param array $origins Array of origin coordinates [['lat' => 40.7128, 'lng' => -74.0060], ...]
     * @param array $destinations Array of destination coordinates [['lat' => 40.7589, 'lng' => -73.9851], ...]
     * @param string $mode Travel mode (driving, walking, bicycling, transit)
     * @param string $units Unit system (metric, imperial)
     * @return array Distance matrix results
     */
    public function calculateDistanceMatrix(array $origins, array $destinations, string $mode = 'driving', string $units = 'metric'): array
    {
        // Normalize coordinates (auto-correct common lat/lon swap) before any validation/API calls
        $origins = array_map(function ($o) {
            $corrected = false;
            $normalized = $this->normalizeCoordinate($o, $corrected);
            if ($corrected) {
                Log::warning('Auto-corrected swapped origin coordinates (lat/lon).', ['original' => $o, 'normalized' => $normalized]);
            }
            return $normalized;
        }, $origins);

        $destinations = array_map(function ($d) {
            $corrected = false;
            $normalized = $this->normalizeCoordinate($d, $corrected);
            if ($corrected) {
                Log::warning('Auto-corrected swapped destination coordinates (lat/lon).', ['original' => $d, 'normalized' => $normalized]);
            }
            return $normalized;
        }, $destinations);

        // Validate inputs
        if (empty($origins) || empty($destinations)) {
            Log::warning('Empty origins or destinations provided to calculateDistanceMatrix');
            return [
                'distances' => [],
                'durations' => [],
                'origin_addresses' => [],
                'destination_addresses' => [],
                'status' => 'INVALID_INPUT'
            ];
        }

        // Validate coordinates
        foreach ($origins as $origin) {
            if (!$this->isValidCoordinate($origin)) {
                Log::warning('Invalid origin coordinates provided', ['origin' => $origin]);
                return [
                    'distances' => [],
                    'durations' => [],
                    'origin_addresses' => [],
                    'destination_addresses' => [],
                    'status' => 'INVALID_ORIGIN_COORDINATES'
                ];
            }
        }

        foreach ($destinations as $destination) {
            if (!$this->isValidCoordinate($destination)) {
                Log::warning('Invalid destination coordinates provided', ['destination' => $destination]);
                return [
                    'distances' => [],
                    'durations' => [],
                    'origin_addresses' => [],
                    'destination_addresses' => [],
                    'status' => 'INVALID_DESTINATION_COORDINATES'
                ];
            }
        }

        if (empty($this->apiKey)) {
            Log::warning('Google Distance Matrix API key not configured');
            return [
                'distances' => [],
                'durations' => [],
                'origin_addresses' => [],
                'destination_addresses' => [],
                'status' => 'API_KEY_NOT_CONFIGURED'
            ];
        }

        // Create cache key based on origins, destinations, mode, and units
        $cacheKey = 'distance_matrix_' . md5(serialize([$origins, $destinations, $mode, $units]));
        
        // Check cache first (cache for 1 hour)
        $cachedResult = Cache::get($cacheKey);
        if ($cachedResult !== null) {
            return $cachedResult;
        }

        try {
            // Format origins and destinations for Google API
            $originsString = $this->formatCoordinatesForApi($origins);
            $destinationsString = $this->formatCoordinatesForApi($destinations);

            $response = Http::timeout(10)->get($this->baseUrl, [
                'origins' => $originsString,
                'destinations' => $destinationsString,
                'mode' => $mode,
                'units' => $units,
                'key' => $this->apiKey,
            ]);

            if (!$response->successful()) {
                Log::error('Google Distance Matrix API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return $this->fallbackToHaversine($origins, $destinations);
            }

            $data = $response->json();

            if ($data['status'] !== 'OK') {
                Log::error('Google Distance Matrix API returned error', [
                    'status' => $data['status'],
                    'error_message' => $data['error_message'] ?? 'Unknown error'
                ]);
                // Fallback for entire matrix when Google returns a non-OK top-level status
                return $this->fallbackToHaversine($origins, $destinations);
            }

            $result = $this->parseDistanceMatrixResponse($data);

            // Fill in FALLBACK distances for any elements with missing/invalid results (e.g., ZERO_RESULTS)
            // We have access to $origins and $destinations here to compute Haversine distances
            if (!empty($result['distances'])) {
                foreach ($result['distances'] as $rowIndex => $row) {
                    foreach ($row as $colIndex => $element) {
                        $needsFallback = $element['status'] !== 'OK' || $element['distance'] === null;
                        if ($needsFallback && isset($origins[$rowIndex]) && isset($destinations[$colIndex])) {
                            $origin = $origins[$rowIndex];
                            $destination = $destinations[$colIndex];
                            $lat1 = isset($origin['lat']) ? $origin['lat'] : $origin['latitude'];
                            $lng1 = isset($origin['lng']) ? $origin['lng'] : $origin['longitude'];
                            $lat2 = isset($destination['lat']) ? $destination['lat'] : $destination['latitude'];
                            $lng2 = isset($destination['lng']) ? $destination['lng'] : $destination['longitude'];

                            $fallbackKm = $this->haversineDistance((float)$lat1, (float)$lng1, (float)$lat2, (float)$lng2);
                            $result['distances'][$rowIndex][$colIndex] = [
                                'distance' => $fallbackKm * 1000,
                                'distance_text' => number_format($fallbackKm, 1) . ' km',
                                'duration' => null,
                                'duration_text' => 'N/A',
                                'status' => 'FALLBACK'
                            ];
                            $result['status'] = 'FALLBACK';
                        }
                    }
                }
            }
            
            // Cache the result for 1 hour
            Cache::put($cacheKey, $result, 3600);
            
            return $result;

        } catch (\Exception $e) {
            Log::error('Exception in DistanceService::calculateDistanceMatrix', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'distances' => [],
                'durations' => [],
                'origin_addresses' => [],
                'destination_addresses' => [],
                'status' => 'EXCEPTION_ERROR'
            ];
        }
    }

    /**
     * Calculate distance between a single origin and multiple destinations
     *
     * @param array $origin Origin coordinates ['lat' => 40.7128, 'lng' => -74.0060]
     * @param array $destinations Array of destination coordinates
     * @param string $mode Travel mode
     * @param string $units Unit system
     * @return array Distance results
     */
    public function calculateDistancesFromOrigin(array $origin, array $destinations, string $mode = 'driving', string $units = 'metric'): array
    {
        return $this->calculateDistanceMatrix([$origin], $destinations, $mode, $units);
    }

    /**
     * Calculate distance between two points using Google API
     *
     * @param array $origin Origin coordinates ['lat' => 40.7128, 'lng' => -74.0060]
     * @param array $destination Destination coordinates ['lat' => 40.7589, 'lng' => -73.9851]
     * @param string $mode Travel mode
     * @param string $units Unit system
     * @return array|null Distance result or null if failed
     */
    public function calculateDistance(array $origin, array $destination, string $mode = 'driving', string $units = 'metric'): ?array
    {
        // Debug logging
        Log::info('DistanceService::calculateDistance called', [
            'origin' => $origin,
            'destination' => $destination,
            'mode' => $mode,
            'units' => $units
        ]);
        // Normalize inputs for single calculation as well
        $originCorrected = false;
        $destinationCorrected = false;
        $origin = $this->normalizeCoordinate($origin, $originCorrected);
        $destination = $this->normalizeCoordinate($destination, $destinationCorrected);
        if ($originCorrected || $destinationCorrected) {
            Log::warning('Auto-corrected swapped coordinates for single calculation.', [
                'origin_corrected' => $originCorrected,
                'destination_corrected' => $destinationCorrected,
                'origin' => $origin,
                'destination' => $destination
            ]);
        }

        $result = $this->calculateDistanceMatrix([$origin], [$destination], $mode, $units);
        
        if (isset($result['distances'][0][0])) {
            $element = $result['distances'][0][0];
            // Attach hint if ZERO_RESULTS and coordinates look swapped
            if (($element['status'] ?? '') === 'ZERO_RESULTS') {
                $hint = $this->buildCoordinateHint($origin, $destination);
                if ($hint) {
                    $element['hint'] = $hint;
                }
            }
            if ($originCorrected || $destinationCorrected) {
                $element['hint'] = trim(($element['hint'] ?? '') . ' Coordinates were auto-corrected (lat/lon swapped).');
            }
            Log::info('DistanceService::calculateDistance result', [
                'result' => $element
            ]);
            return $element;
        }
        
        Log::warning('DistanceService::calculateDistance failed', [
            'result' => $result
        ]);
        return null;
    }

    /**
     * Format coordinates array for Google API
     *
     * @param array $coordinates Array of coordinate arrays
     * @return string Formatted string for API
     */
    private function formatCoordinatesForApi(array $coordinates): string
    {
        $formatted = [];
        foreach ($coordinates as $coord) {
            // Handle both coordinate formats
            $lat = isset($coord['lat']) ? $coord['lat'] : $coord['latitude'];
            $lng = isset($coord['lng']) ? $coord['lng'] : $coord['longitude'];
            $formatted[] = $lat . ',' . $lng;
        }
        return implode('|', $formatted);
    }

    /**
     * Parse Google Distance Matrix API response
     *
     * @param array $response Google API response
     * @return array Parsed distance matrix
     */
    private function parseDistanceMatrixResponse(array $response): array
    {
        $distances = [];
        $durations = [];

        foreach ($response['rows'] as $rowIndex => $row) {
            $distances[$rowIndex] = [];
            $durations[$rowIndex] = [];
            
            foreach ($row['elements'] as $elementIndex => $element) {
                if ($element['status'] === 'OK') {
                    $distances[$rowIndex][$elementIndex] = [
                        'distance' => $element['distance']['value'], // Distance in meters
                        'distance_text' => $element['distance']['text'], // Human readable distance
                        'duration' => $element['duration']['value'], // Duration in seconds
                        'duration_text' => $element['duration']['text'], // Human readable duration
                        'status' => 'OK'
                    ];
                    $durations[$rowIndex][$elementIndex] = $element['duration']['value'];
                } else {
                    $distances[$rowIndex][$elementIndex] = [
                        'distance' => null,
                        'distance_text' => 'N/A',
                        'duration' => null,
                        'duration_text' => 'N/A',
                        'status' => $element['status']
                    ];
                    $durations[$rowIndex][$elementIndex] = null;
                }
            }
        }

        return [
            'distances' => $distances,
            'durations' => $durations,
            'origin_addresses' => $response['origin_addresses'] ?? [],
            'destination_addresses' => $response['destination_addresses'] ?? [],
            'status' => $response['status']
        ];
    }

    /**
     * Fallback to Haversine formula when Google API fails
     *
     * @param array $origins
     * @param array $destinations
     * @return array Haversine distance matrix
     */
    private function fallbackToHaversine(array $origins, array $destinations): array
    {
        Log::info('Using Haversine formula as fallback for distance calculation');
        
        $distances = [];
        
        foreach ($origins as $originIndex => $origin) {
            $distances[$originIndex] = [];
            
            foreach ($destinations as $destIndex => $destination) {
                $distance = $this->haversineDistance(
                    $origin['lat'], $origin['lng'],
                    $destination['lat'], $destination['lng']
                );
                
                $distances[$originIndex][$destIndex] = [
                    'distance' => $distance * 1000, // Convert to meters
                    'distance_text' => number_format($distance, 1) . ' km',
                    'duration' => null, // Haversine doesn't provide duration
                    'duration_text' => 'N/A',
                    'status' => 'OK'
                ];
            }
        }

        return [
            'distances' => $distances,
            'durations' => array_fill(0, count($origins), array_fill(0, count($destinations), null)),
            'origin_addresses' => [],
            'destination_addresses' => [],
            'status' => 'FALLBACK'
        ];
    }

    /**
     * Calculate distance using Haversine formula
     *
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float Distance in kilometers
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Build a human-friendly hint if coordinates appear swapped or invalid
     */
    private function buildCoordinateHint(array $origin, array $destination): ?string
    {
        $looksSwapped = function(array $coord): bool {
            $lat = $coord['lat'] ?? $coord['latitude'] ?? null;
            $lng = $coord['lng'] ?? $coord['longitude'] ?? null;
            if (!is_numeric($lat) || !is_numeric($lng)) return false;
            // Heuristic: latitude out of typical range for populated areas and longitude small
            return abs((float)$lat) > 60 && abs((float)$lng) < 60;
        };

        $msgs = [];
        if ($looksSwapped($origin)) {
            $msgs[] = 'Origin coordinates look swapped (lat/lon).';
        }
        if ($looksSwapped($destination)) {
            $msgs[] = 'Destination coordinates look swapped (lat/lon).';
        }

        if (!empty($msgs)) {
            return implode(' ', $msgs) . ' Please verify latitude and longitude order.';
        }
        return null;
    }

    /**
     * Normalize coordinate: if it looks swapped (lat too large, lon small), swap values.
     * Preserves original keys (lat/lng or latitude/longitude).
     */
    private function normalizeCoordinate(array $coord, bool &$wasCorrected): array
    {
        $wasCorrected = false;
        $hasLatLng = isset($coord['lat']) && isset($coord['lng']);
        $lat = $hasLatLng ? $coord['lat'] : ($coord['latitude'] ?? null);
        $lng = $hasLatLng ? $coord['lng'] : ($coord['longitude'] ?? null);

        if (is_numeric($lat) && is_numeric($lng)) {
            $latF = (float)$lat;
            $lngF = (float)$lng;
            if (abs($latF) > 60 && abs($lngF) < 60) {
                // Swap
                $tmp = $latF; $latF = $lngF; $lngF = $tmp;
                $wasCorrected = true;
            }
            if ($hasLatLng) {
                $coord['lat'] = $latF; $coord['lng'] = $lngF;
            } else {
                $coord['latitude'] = $latF; $coord['longitude'] = $lngF;
            }
        }
        return $coord;
    }

    /**
     * Validate coordinate array
     *
     * @param array $coordinate
     * @return bool
     */
    private function isValidCoordinate(array $coordinate): bool
    {
        // Handle both coordinate formats: lat/lng and latitude/longitude
        $lat = null;
        $lng = null;
        
        if (isset($coordinate['lat']) && isset($coordinate['lng'])) {
            $lat = $coordinate['lat'];
            $lng = $coordinate['lng'];
        } elseif (isset($coordinate['latitude']) && isset($coordinate['longitude'])) {
            $lat = $coordinate['latitude'];
            $lng = $coordinate['longitude'];
        } else {
            return false;
        }

        // Check if coordinates are numeric and within valid ranges
        return is_numeric($lat) && is_numeric($lng) &&
               $lat >= -90 && $lat <= 90 &&
               $lng >= -180 && $lng <= 180;
    }

    /**
     * Check if Google API is available
     *
     * @return bool
     */
    public function isGoogleApiAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Get API status information
     *
     * @return array
     */
    public function getApiStatus(): array
    {
        return [
            'google_api_available' => $this->isGoogleApiAvailable(),
            'api_key_configured' => !empty($this->apiKey),
            'fallback_method' => 'haversine_formula',
            'cache_enabled' => true,
            'max_origins_per_request' => 25,
            'max_destinations_per_request' => 25
        ];
    }
}
