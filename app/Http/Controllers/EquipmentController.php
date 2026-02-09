<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class EquipmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Apply company scope manually
        $query = Equipment::with('category');
        
        // Add company_id filter if user has company_id
        if (Auth::check() && Auth::user()->company_id) {
            $query->where('company_id', Auth::user()->company_id);
        }
        
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($search) use ($q) {
                $search->where('name', 'like', "%{$q}%")
                       ->orWhere('description', 'like', "%{$q}%");
            });
        }
        $equipment = $query->paginate(10);
        // Also apply company scope to categories
        $categoriesBaseQuery = EquipmentCategory::query();
        if (Auth::check() && Auth::user()->company_id) {
            $categoriesBaseQuery->where('company_id', Auth::user()->company_id);
        }
        // Get all categories for dropdowns
        $allCategories = (clone $categoriesBaseQuery)->get();
        // Get paginated categories for table display
        $categories = (clone $categoriesBaseQuery)->paginate(10);
        
        return view('equipment.manage', compact('equipment', 'categories', 'allCategories'));
    }

    /**
     * Store a newly created resource in storage.
     */
  public function store(Request $request)
{
    $request->validate([
        'eq_name'   => 'required|string|max:255',
        'eq_desc'   => 'nullable|string',
        'category_id'  => 'required|string|max:255',
        'requires_multiple_resources' => 'nullable|boolean',
    ]);

    Equipment::create([
        'name'        => $request->eq_name,
        'description' => $request->eq_desc,
        'category_id' => $request->category_id,
        'requires_multiple_resources' => $request->boolean('requires_multiple_resources'),
        'is_active'   => true,
        'company_id'  => Auth::user()->company_id
    ]);

    return redirect()->route('equipment.index')->with('success', 'Equipment added successfully.');
}






    /**
     * Display the specified resource.
     */
    public function show(Equipment $equipment): JsonResponse
    {
        // Check if user has access to this equipment (company scope)
        if (Auth::check() && Auth::user()->company_id && $equipment->company_id !== Auth::user()->company_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $equipment->load('category');
        return response()->json($equipment);
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, Equipment $equipment)
{
    // Check if user has access to this equipment (company scope)
    if (Auth::check() && Auth::user()->company_id && $equipment->company_id !== Auth::user()->company_id) {
        return redirect()->route('equipment.index')->with('error', 'Unauthorized access.');
    }

    $request->validate([
        'eq_name'   => 'required|string|max:255',
        'eq_desc'   => 'nullable|string',
        'category_id'  => 'required|string|max:255',
        'requires_multiple_resources' => 'nullable|boolean',
    ]);

    $equipment->update([
        'name'        => $request->eq_name,
        'description' => $request->eq_desc,
        'category_id' => $request->category_id,
        'requires_multiple_resources' => $request->boolean('requires_multiple_resources'),
    ]);

    return redirect()->route('equipment.index')->with('success', 'Equipment updated successfully.');
}

    /**
     * Remove the specified resource from storage.
     */
  public function destroy(Equipment $equipment)
{
    // Check if user has access to this equipment (company scope)
    if (Auth::check() && Auth::user()->company_id && $equipment->company_id !== Auth::user()->company_id) {
        return redirect()->route('equipment.index')->with('error', 'Unauthorized access.');
    }

    $equipment->delete();
    return redirect()->route('equipment.index')->with('success', 'Equipment deleted successfully.');
}
    /**
     * Get all equipment for API calls
     */
    public function getAll(): JsonResponse
    {
        $query = Equipment::with('category');
        
        // Apply company scope
        if (Auth::check() && Auth::user()->company_id) {
            $query->where('company_id', Auth::user()->company_id);
        }
        
        $equipment = $query->get();
        return response()->json($equipment);
    }

    /**
     * Get equipment by category for AJAX calls
     */
    public function getByCategory($categoryId): JsonResponse
    {
        try {
            $query = Equipment::where('category_id', $categoryId)
                ->where('is_active', true);
            
            // Apply company scope
            if (Auth::check() && Auth::user()->company_id) {
                $query->where('company_id', Auth::user()->company_id);
            }
            
            $equipments = $query->orderBy('name')->get();
            
            return response()->json([
                'success' => true,
                'equipments' => $equipments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading equipments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk import equipment
     */
    public function bulkImport(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'equipment' => 'required|array',
                'equipment.*.eq_name' => 'required|string|max:255',
                'equipment.*.category_name' => 'required|string|max:255',
            ]);

            $importedCount = 0;
            $companyId = Auth::user()->company_id;
            
            foreach ($request->equipment as $row) {
                // Find or create category
                $categoryName = trim($row['category_name']);
                $category = EquipmentCategory::firstOrCreate(
                    [
                        'name' => $categoryName, 
                        'company_id' => $companyId
                    ],
                    [
                        'description' => 'Imported via bulk upload',
                        'is_active' => true
                    ]
                );
                
                // Create equipment
                Equipment::create([
                    'name' => $row['eq_name'],
                    'description' => $row['eq_desc'] ?? null,
                    'category_id' => $category->id,
                    'requires_multiple_resources' => !empty($row['requires_multiple_resources']) && strtolower($row['requires_multiple_resources']) === 'yes',
                    'is_active' => true,
                    'company_id' => $companyId
                ]);
                
                $importedCount++;
            }

            return response()->json([
                'success' => true,
                'imported_count' => $importedCount
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get equipment details for AJAX calls
     */
    public function getDetails(Equipment $equipment): JsonResponse
    {
        try {
            // Check if user has access to this equipment (company scope)
            if (Auth::check() && Auth::user()->company_id && $equipment->company_id !== Auth::user()->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }
            
            $equipment->load('category');
            
            return response()->json([
                'success' => true,
                'equipment' => $equipment
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading equipment details: ' . $e->getMessage()
            ], 500);
        }
    }
}
