<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LocationManagementController extends Controller
{
    /**
     * Display a listing of countries and cities.
     */
    public function index(Request $request)
    {
        $countries = Country::with('cities')->paginate(10);
        $cities = City::with('country')->paginate(10);
        
        return view('locations.manage', compact('countries', 'cities'));
    }

    /**
     * Display countries management page.
     */
    public function countries(Request $request)
    {
        $query = Country::with('cities');
        
        // Apply search filter if search term exists
        if ($request->has('q') && $request->q != '') {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('code', 'LIKE', "%{$searchTerm}%");
            });
        }
        
        $countries = $query->paginate(10)->appends(['q' => $request->q]);
        
        return view('locations.managercountry', compact('countries'));
    }

    /**
     * Display cities management page.
     */
    public function cities(Request $request)
    {
        $query = City::with('country');
        
        // Apply search filter if search term exists
        if ($request->has('q') && $request->q != '') {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhereHas('country', function($q) use ($searchTerm) {
                      $q->where('name', 'LIKE', "%{$searchTerm}%");
                  });
            });
        }
        
        $cities = $query->paginate(10)->appends(['q' => $request->q]);
        $countries = Country::active()->get(); // Get all countries for dropdown
        
        return view('locations.managercities', compact('cities', 'countries'));
    }

    /**
     * Store a newly created country.
     */
    public function storeCountry(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Country::create([
            'name' => $request->name,
            'is_active' => true,
        ]);

        return redirect()->route('location-management.countries.index')->with('success', 'Country added successfully.');
    }

    /**
     * Store a newly created city.
     */
    public function storeCity(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
        ]);

        City::create([
            'name' => $request->name,
            'country_id' => $request->country_id,
            'is_active' => true,
        ]);

        return redirect()->route('location-management.cities.index')->with('success', 'City added successfully.');
    }

    /**
     * Update the specified country.
     */
    public function updateCountry(Request $request, Country $country)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $country->update([
            'name' => $request->name,
        ]);

        return redirect()->route('location-management.countries.index')->with('success', 'Country updated successfully.');
    }

    /**
     * Update the specified city.
     */
    public function updateCity(Request $request, City $city)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
        ]);

        $city->update([
            'name' => $request->name,
            'country_id' => $request->country_id,
        ]);

        return redirect()->route('location-management.cities.index')->with('success', 'City updated successfully.');
    }

    /**
     * Remove the specified country.
     */
    public function destroyCountry(Country $country)
    {
        $country->delete();
        return redirect()->route('location-management.countries.index')->with('success', 'Country deleted successfully.');
    }

    /**
     * Remove the specified city.
     */
    public function destroyCity(City $city)
    {
        $city->delete();
        return redirect()->route('location-management.cities.index')->with('success', 'City deleted successfully.');
    }

    /**
     * Get all countries for AJAX calls.
     */
    public function getCountries(): JsonResponse
    {
        try {
            $countries = Country::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
            
            return response()->json([
                'success' => true,
                'countries' => $countries
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading countries: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get cities by country for AJAX calls.
     */
    public function getCitiesByCountry($countryId): JsonResponse
    {
        try {
            $cities = City::where('country_id', $countryId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
            
            return response()->json([
                'success' => true,
                'cities' => $cities
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading cities: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display cities for a specific country.
     */
    public function countryCities(Request $request, Country $country)
    {
        $query = City::where('country_id', $country->id)->with('country');
        
        // Apply search filter if search term exists
        if ($request->has('q') && $request->q != '') {
            $searchTerm = $request->q;
            $query->where('name', 'LIKE', "%{$searchTerm}%");
        }
        
        $cities = $query->paginate(10)->appends(['q' => $request->q]);
        
        return view('locations.countrycities', compact('cities', 'country'));
    }

    /**
     * Import countries and cities from Excel.
     */
    public function importCountries(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'data' => 'required|string',
            ]);

            $data = json_decode($request->data, true);
            
            if (!is_array($data) || empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data format'
                ], 400);
            }

            // Clear existing data
            // Note: We use DELETE for countries instead of TRUNCATE because MySQL
            // does not allow TRUNCATE on a table that is referenced by a foreign key
            // constraint (even if the child table is empty).
            City::truncate();              // Safe: child table
            Country::query()->delete();    // Use DELETE instead of TRUNCATE for parent table

            // Process data - group by country
            $countriesMap = [];
            foreach ($data as $row) {
                $countryName = $row['country_name'] ?? '';
                $cityName = $row['city_name'] ?? '';

                if (empty($countryName)) {
                    continue;
                }

                // Create or get country
                if (!isset($countriesMap[$countryName])) {
                    $country = Country::create([
                        'name' => $countryName,
                        'is_active' => true,
                    ]);
                    $countriesMap[$countryName] = $country;
                } else {
                    $country = $countriesMap[$countryName];
                }

                // Add city if provided
                if (!empty($cityName)) {
                    City::create([
                        'name' => $cityName,
                        'country_id' => $country->id,
                        'is_active' => true,
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Countries and cities imported successfully',
                'countries_count' => count($countriesMap),
                'cities_count' => City::count()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error importing data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import cities from Excel for a specific country.
     */
    public function importCities(Request $request, Country $country): JsonResponse
    {
        try {
            $request->validate([
                'data' => 'required|string',
            ]);

            $data = json_decode($request->data, true);
            
            if (!is_array($data) || empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data format'
                ], 400);
            }

            // Clear existing cities for this country
            City::where('country_id', $country->id)->delete();

            $importedCount = 0;
            foreach ($data as $row) {
                $cityName = $row['city_name'] ?? $row['name'] ?? '';
                
                if (empty($cityName)) {
                    continue;
                }

                City::create([
                    'name' => $cityName,
                    'country_id' => $country->id,
                    'is_active' => true,
                ]);
                $importedCount++;
            }

            return response()->json([
                'success' => true,
                'message' => 'Cities imported successfully',
                'cities_count' => $importedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error importing data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk import cities from Excel (for all countries).
     */
    public function bulkImportCities(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'data' => 'required|string',
            ]);

            $data = json_decode($request->data, true);
            
            if (!is_array($data) || empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data format'
                ], 400);
            }

            $importedCount = 0;
            $errors = [];

            foreach ($data as $row) {
                $cityName = $row['city_name'] ?? '';
                $countryId = $row['country_id'] ?? null;
                
                if (empty($cityName)) {
                    continue;
                }

                if (empty($countryId)) {
                    $errors[] = "City '{$cityName}' skipped: Country ID is required";
                    continue;
                }

                // Verify country exists
                $country = Country::find($countryId);
                if (!$country) {
                    $errors[] = "City '{$cityName}' skipped: Country ID {$countryId} not found";
                    continue;
                }

                City::create([
                    'name' => $cityName,
                    'country_id' => $countryId,
                    'is_active' => true,
                ]);
                $importedCount++;
            }

            $message = "Cities imported successfully. Imported: {$importedCount}";
            if (count($errors) > 0) {
                $message .= ". Errors: " . count($errors);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'cities_count' => $importedCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error importing data: ' . $e->getMessage()
            ], 500);
        }
    }
}
