<?php

namespace App\Http\Controllers;

use App\Models\ParentService;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ParentServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = ParentService::with('category');
        
        // Filter by company_id for non-super_admin users
        if (Auth::check() && Auth::user()->role !== 'super_admin') {
            $query->where('company_id', Auth::user()->company_id);
        }
        
        // Search functionality
        if ($request->has('q') && $request->q) {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }
        
        $parentServices = $query->orderBy('name')->paginate(10);
        $categories = ServiceCategory::where('is_active', true)
            ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            })
            ->orderBy('name')->get();
        
        return view('services.parent-services.index', compact('parentServices', 'categories'));
    }

    public function create()
    {
        $categories = ServiceCategory::where('is_active', true)
            ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            })
            ->orderBy('name')->get();
        return view('services.parent-services.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:service_categories,id',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            ParentService::create([
                'name' => $request->name,
                'description' => $request->description,
                'category_id' => $request->category_id ?: null,
                'is_active' => $request->boolean('is_active'),
                'company_id' => Auth::user()->company_id ?? null
            ]);

            DB::commit();

            return redirect()->route('parent-services.index')
                ->with('success', 'Parent service created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating parent service: ' . $e->getMessage());
        }
    }

    public function show(ParentService $parentService)
    {
        $parentService->load(['category', 'services' => function($query) {
            $query->orderBy('name');
        }]);
        
        return view('services.parent-services.show', compact('parentService'));
    }

    public function edit(ParentService $parentService)
    {
        $categories = ServiceCategory::where('is_active', true)
            ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                $q->where('company_id', Auth::user()->company_id);
            })
            ->orderBy('name')->get();
        return view('services.parent-services.edit', compact('parentService', 'categories'));
    }

    public function update(Request $request, ParentService $parentService)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:service_categories,id',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            $parentService->update([
                'name' => $request->name,
                'description' => $request->description,
                'category_id' => $request->category_id ?: null,
                'is_active' => $request->boolean('is_active'),
            ]);

            DB::commit();

            return redirect()->route('parent-services.index')
                ->with('success', 'Parent service updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating parent service: ' . $e->getMessage());
        }
    }

    public function destroy(ParentService $parentService)
    {
        try {
            // Check if parent service has child services
            if ($parentService->services()->count() > 0) {
                return redirect()->back()
                    ->with('error', 'Cannot delete parent service that has child services. Please move or delete the child services first.');
            }

            $parentService->delete();

            return redirect()->route('parent-services.index')
                ->with('success', 'Parent service deleted successfully.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting parent service: ' . $e->getMessage());
        }
    }

    // API endpoints for AJAX calls
    public function getByCategory($categoryId)
    {
        try {
            $user = Auth::user();
            $companyId = $user->company_id;
            
            // If user's company is a partner company, use owner company's ID
            if ($companyId) {
                $userCompany = \App\Models\Company::find($companyId);
                if ($userCompany && $userCompany->isPartnerCompany()) {
                    $companyId = $userCompany->parent_company_id;
                }
            }
            
            $parentServicesQuery = ParentService::where('category_id', $categoryId)
                ->where('is_active', true);
            
            // Filter by company_id if user has one
            if ($companyId) {
                $parentServicesQuery->whereHas('category', function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where('is_active', true);
                });
            }
            
            $parentServices = $parentServicesQuery->orderBy('name')->get();
            
            return response()->json([
                'success' => true,
                'parent_services' => $parentServices
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading parent services: ' . $e->getMessage()
            ], 500);
        }
    }
}
