<?php

namespace App\Http\Controllers;

use App\Services\DistanceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class DistanceController extends Controller
{
    private $distanceService;

    public function __construct(DistanceService $distanceService)
    {
        $this->distanceService = $distanceService;
    }

    /**
     * Calculate distances between workstations and users
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function calculateDistances(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'workstation' => 'required|array',
            'workstation.latitude' => 'required|numeric|between:-90,90',
            'workstation.longitude' => 'required|numeric|between:-180,180',
            'users' => 'required|array|min:1',
            'users.*.latitude' => 'required|numeric|between:-90,90',
            'users.*.longitude' => 'required|numeric|between:-180,180',
            'mode' => 'sometimes|string|in:driving,walking,bicycling,transit',
            'units' => 'sometimes|string|in:metric,imperial'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid input data',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $workstation = $request->input('workstation');
            $users = $request->input('users');
            $mode = $request->input('mode', 'driving');
            $units = $request->input('units', 'metric');

            // Calculate distances using Google Distance Matrix API
            $result = $this->distanceService->calculateDistancesFromOrigin(
                $workstation,
                $users,
                $mode,
                $units
            );

            // Format response for frontend
            $formattedResult = [
                'success' => true,
                'api_status' => $result['status'],
                'distances' => [],
                'workstation' => $workstation,
                'users' => []
            ];

            // Process distance results
            if (isset($result['distances'][0])) {
                foreach ($result['distances'][0] as $index => $distanceData) {
                    $user = $users[$index];
                    $user['distance'] = $distanceData['distance'] ? $distanceData['distance'] / 1000 : null; // Convert to km
                    $user['distance_text'] = $distanceData['distance_text'];
                    $user['duration'] = $distanceData['duration'];
                    $user['duration_text'] = $distanceData['duration_text'];
                    $user['status'] = $distanceData['status'];
                    
                    $formattedResult['users'][] = $user;
                }
            }

            return response()->json($formattedResult);

        } catch (\Exception $e) {
            \Log::error('Distance calculation error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error calculating distances',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate distance between two points
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function calculateDistance(Request $request): JsonResponse
    {
        // Debug logging
        \Log::info('DistanceController::calculateDistance called', [
            'request_data' => $request->all()
        ]);

        $validator = Validator::make($request->all(), [
            'origin' => 'required|array',
            'origin.latitude' => 'required|numeric|between:-90,90',
            'origin.longitude' => 'required|numeric|between:-180,180',
            'destination' => 'required|array',
            'destination.latitude' => 'required|numeric|between:-90,90',
            'destination.longitude' => 'required|numeric|between:-180,180',
            'mode' => 'sometimes|string|in:driving,walking,bicycling,transit',
            'units' => 'sometimes|string|in:metric,imperial'
        ]);

        if ($validator->fails()) {
            \Log::error('DistanceController validation failed', [
                'errors' => $validator->errors()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Invalid input data',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Map incoming latitude/longitude to lat/lng expected by DistanceService
            $origin = [
                'lat' => $request->input('origin.latitude'),
                'lng' => $request->input('origin.longitude'),
            ];
            $destination = [
                'lat' => $request->input('destination.latitude'),
                'lng' => $request->input('destination.longitude'),
            ];
            $mode = $request->input('mode', 'driving');
            $units = $request->input('units', 'metric');

            \Log::info('DistanceController processing', [
                'origin' => $origin,
                'destination' => $destination,
                'mode' => $mode,
                'units' => $units
            ]);

            // Calculate distance using Google Distance Matrix API
            $result = $this->distanceService->calculateDistance(
                $origin,
                $destination,
                $mode,
                $units
            );

            \Log::info('DistanceController result', [
                'result' => $result
            ]);

            if ($result) {
                // If Google returns ZERO_RESULTS or distance is null, send explicit message with hints
                if (empty($result['distance']) || ($result['status'] ?? '') === 'ZERO_RESULTS') {
                    return response()->json([
                        'success' => false,
                        'distance' => null,
                        'status' => $result['status'] ?? 'UNKNOWN',
                        'message' => $result['hint'] ?? 'Google returned ZERO_RESULTS. Please verify coordinates.'
                    ], 200);
                }

                return response()->json([
                    'success' => true,
                    'distance' => $result['distance'] ? $result['distance'] / 1000 : null, // Convert to km
                    'distance_text' => $result['distance_text'],
                    'duration' => $result['duration'],
                    'duration_text' => $result['duration_text'],
                    'status' => $result['status']
                ]);
            } else {
                \Log::error('DistanceController::calculateDistance failed - no result returned from service', [
                    'origin' => $origin,
                    'destination' => $destination,
                    'mode' => $mode,
                    'units' => $units
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to calculate distance'
                ], 500);
            }

        } catch (\Exception $e) {
            \Log::error('Single distance calculation error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error calculating distance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get API status information
     *
     * @return JsonResponse
     */
    public function getApiStatus(): JsonResponse
    {
        try {
            $status = $this->distanceService->getApiStatus();
            
            return response()->json([
                'success' => true,
                'status' => $status
            ]);
            
        } catch (\Exception $e) {
            \Log::error('API status check error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error checking API status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test distance calculation with sample data
     *
     * @return JsonResponse
     */
    public function testDistanceCalculation(): JsonResponse
    {
        try {
            // Test with sample coordinates (New York to Los Angeles)
            $origin = ['lat' => 40.7128, 'lng' => -74.0060]; // New York
            $destination = ['lat' => 34.0522, 'lng' => -118.2437]; // Los Angeles
            
            $result = $this->distanceService->calculateDistance($origin, $destination);
            
            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Distance calculation test successful',
                    'test_data' => [
                        'origin' => $origin,
                        'destination' => $destination,
                        'result' => $result
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Distance calculation test failed'
                ], 500);
            }
            
        } catch (\Exception $e) {
            \Log::error('Distance calculation test error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Distance calculation test error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Debug coordinates endpoint
     *
     * @return JsonResponse
     */
    public function debugCoordinates(): JsonResponse
    {
        try {
            // Get sample workstation data
            $workStations = \App\Models\Site::where('company_id', auth()->user()->company_id)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->limit(3)
                ->get(['id', 'name', 'latitude', 'longitude', 'city', 'country']);
            
            // Get sample user data
            $users = \App\Models\User::where('company_id', auth()->user()->company_id)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->limit(3)
                ->get(['id', 'name', 'latitude', 'longitude', 'city', 'country']);
            
            return response()->json([
                'success' => true,
                'workstations' => $workStations,
                'users' => $users,
                'message' => 'Coordinate data retrieved for debugging'
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Debug coordinates error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving coordinate data',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
