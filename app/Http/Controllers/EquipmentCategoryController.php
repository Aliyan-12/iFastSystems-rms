<?php

namespace App\Http\Controllers;

use App\Models\EquipmentCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class EquipmentCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $categories = EquipmentCategory::all();
        return response()->json($categories);
    }

    /**
     * Store a newly created resource in storage.
     */
  public function store(Request $request)
{
    $request->validate([

        'cat_name' => 'required|string|max:255',
        'cat_desc' => 'nullable|string'
    ]);

    EquipmentCategory::create([
        'name'        => $request->cat_name,
        'description' => $request->cat_desc,
        'is_active'   => true,
        'company_id'  => Auth::user()->company_id
    ]);

    return redirect()->route('equipment.index')->with('success', 'Category added successfully.');
}




    /**
     * Display the specified resource.
     */
    public function show(EquipmentCategory $equipmentCategory): JsonResponse
    {
        return response()->json($equipmentCategory);
    }

    /**
     * Update the specified resource in storage.
     */
public function update(Request $request, EquipmentCategory $equipmentCategory)
{
    $request->validate([
        'cat_name' => 'required|string|max:255|unique:equipment_categories,name,' . $equipmentCategory->id,
        'cat_desc' => 'nullable|string'
    ]);

    $equipmentCategory->update([
        'name'        => $request->cat_name,
        'description' => $request->cat_desc
    ]);

    return redirect()->route('equipment.index')->with('success', 'Category updated successfully.');
}


    /**
     * Remove the specified resource from storage.
     */
   
public function destroy(EquipmentCategory $equipmentCategory)
{
    if ($equipmentCategory->equipment()->count() > 0) {
        return redirect()->route('equipment.index')->with('error', 'Cannot delete category with assigned equipment.');
    }

    $equipmentCategory->delete();
    return redirect()->route('equipment.index')->with('success', 'Category deleted successfully.');
}

    /**
     * Get all categories for API calls
     */
    public function getAll(): JsonResponse
    {
        $categories = EquipmentCategory::all();
        return response()->json($categories);
    }
}
