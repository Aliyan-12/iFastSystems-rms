<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CoordinateDebugController extends Controller
{
    /**
     * Check and fix coordinate data issues
     */
    public function checkCoordinates(): JsonResponse
    {
        try {
            $companyId = auth()->user()->company_id;
            
            // Get sites with coordinates
            $sites = Site::where('company_id', $companyId)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['id', 'name', 'latitude', 'longitude', 'city', 'country']);
            
            // Get users with coordinates
            $users = User::where('company_id', $companyId)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get(['id', 'name', 'latitude', 'longitude', 'city', 'country']);
            
            $issues = [];
            
            // Check sites for invalid coordinates
            foreach ($sites as $site) {
                if ($site->latitude > 90 || $site->latitude < -90) {
                    $issues[] = "Site '{$site->name}' has invalid latitude: {$site->latitude}";
                }
                if ($site->longitude > 180 || $site->longitude < -180) {
                    $issues[] = "Site '{$site->name}' has invalid longitude: {$site->longitude}";
                }
            }
            
            // Check users for invalid coordinates
            foreach ($users as $user) {
                if ($user->latitude > 90 || $user->latitude < -90) {
                    $issues[] = "User '{$user->name}' has invalid latitude: {$user->latitude}";
                }
                if ($user->longitude > 180 || $user->longitude < -180) {
                    $issues[] = "User '{$user->name}' has invalid longitude: {$user->longitude}";
                }
            }
            
            return response()->json([
                'success' => true,
                'sites_count' => $sites->count(),
                'users_count' => $users->count(),
                'issues' => $issues,
                'sites' => $sites,
                'users' => $users
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error checking coordinates: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Fix invalid coordinates by setting them to null
     */
    public function fixInvalidCoordinates(): JsonResponse
    {
        try {
            $companyId = auth()->user()->company_id;
            
            // Fix sites with invalid coordinates
            $sitesFixed = Site::where('company_id', $companyId)
                ->where(function($query) {
                    $query->where('latitude', '>', 90)
                          ->orWhere('latitude', '<', -90)
                          ->orWhere('longitude', '>', 180)
                          ->orWhere('longitude', '<', -180);
                })
                ->update([
                    'latitude' => null,
                    'longitude' => null
                ]);
            
            // Fix users with invalid coordinates
            $usersFixed = User::where('company_id', $companyId)
                ->where(function($query) {
                    $query->where('latitude', '>', 90)
                          ->orWhere('latitude', '<', -90)
                          ->orWhere('longitude', '>', 180)
                          ->orWhere('longitude', '<', -180);
                })
                ->update([
                    'latitude' => null,
                    'longitude' => null
                ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Invalid coordinates fixed',
                'sites_fixed' => $sitesFixed,
                'users_fixed' => $usersFixed
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fixing coordinates: ' . $e->getMessage()
            ], 500);
        }
    }
}


