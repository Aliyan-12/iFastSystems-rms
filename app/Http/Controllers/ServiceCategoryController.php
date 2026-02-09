<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ServiceCategory::query()
            ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            });
        
        // Search functionality
        if ($request->has('q') && $request->q) {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }
        
        $categories = $query->orderBy('sort_order')->orderBy('name')->paginate(10);
        
        return view('services.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('services.categories.create');
    }

    public function store(Request $request)
    {
       
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
           'is_active' => 'nullable|in:on,off,1,0,true,false',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        try {
            ServiceCategory::create([
                'name' => $request->name,
                'description' => $request->description,
                'icon' => $request->icon,
                'color' => $request->color,
                'is_active' => $request->has('is_active'),
                'sort_order' => $request->sort_order ?? 0,
                'company_id' => Auth::user()->company_id ?? null,
            ]);

            return redirect()->route('service-categories.index')
                ->with('success', 'Service category created successfully');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating service category: ' . $e->getMessage());
        }
    }

    public function show(ServiceCategory $serviceCategory)
    {
        $serviceCategory->load(['services' => function($query) {
            $query->orderBy('sort_order')->orderBy('name');
        }]);
        
        return view('services.categories.show', compact('serviceCategory'));
    }

    public function edit(ServiceCategory $serviceCategory)
    {
        return view('services.categories.edit', compact('serviceCategory'));
    }

    public function update(Request $request, ServiceCategory $serviceCategory)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:service_categories,name,' . $serviceCategory->id,
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
            'is_active' => 'nullable|in:on,off,1,0,true,false',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        try {
            $serviceCategory->update([
                'name' => $request->name,
                'description' => $request->description,
                'icon' => $request->icon,
                'color' => $request->color,
                'is_active' => $request->has('is_active'),
                'sort_order' => $request->sort_order ?? 0,
               
            ]);

            return redirect()->route('service-categories.index')
                ->with('success', 'Service category updated successfully');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating service category: ' . $e->getMessage());
        }
    }

    public function destroy(ServiceCategory $serviceCategory)
    {
        try {
            // Check if category has services
            if ($serviceCategory->services()->count() > 0) {
                return redirect()->back()
                    ->with('error', 'Cannot delete category that has services. Please move or delete the services first.');
            }

            $serviceCategory->delete();

            return redirect()->route('service-categories.index')
                ->with('success', 'Service category deleted successfully');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting service category: ' . $e->getMessage());
        }
    }

    // API endpoints for AJAX calls
    public function getMainServices($categoryId)
    {
        try {
            $category = ServiceCategory::findOrFail($categoryId);
            $services = $category->services()->where('is_active', true)
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'services' => $services
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading services: ' . $e->getMessage()
            ], 500);
        }
    }
}
