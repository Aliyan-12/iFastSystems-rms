<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CurrencyController extends Controller
{
    /**
     * Display a listing of currencies (Admin only)
     */
    public function index(Request $request)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $query = Currency::with('country');
        
        // Apply search filter if search term exists
        if ($request->has('q') && $request->q != '') {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('code', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('symbol', 'LIKE', "%{$searchTerm}%")
                  ->orWhereHas('country', function($q) use ($searchTerm) {
                      $q->where('name', 'LIKE', "%{$searchTerm}%");
                  });
            });
        }

        $currencies = $query->orderBy('is_current', 'desc')
            ->orderBy('name')
            ->paginate(10)->appends(['q' => $request->q]);

        $countries = Country::active()->orderBy('name')->get();

        return view('currencies.index', compact('currencies', 'countries'));
    }

    /**
     * Store a newly created currency (Admin only)
     */
    public function store(Request $request)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:3|unique:currencies,code',
            'symbol' => 'required|string|max:10',
            'country_id' => 'nullable|exists:countries,id',
        ]);

        Currency::create([
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'symbol' => $request->symbol,
            'country_id' => $request->country_id,
            'is_active' => true,
            'is_current' => false,
        ]);

        return redirect()->route('currencies.index')->with('success', 'Currency added successfully.');
    }

    /**
     * Update the specified currency (Admin only)
     */
    public function update(Request $request, Currency $currency)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:3|unique:currencies,code,' . $currency->id,
            'symbol' => 'required|string|max:10',
            'country_id' => 'nullable|exists:countries,id',
        ]);

        $currency->update([
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'symbol' => $request->symbol,
            'country_id' => $request->country_id,
        ]);

        return redirect()->route('currencies.index')->with('success', 'Currency updated successfully.');
    }

    /**
     * Remove the specified currency (Admin only)
     */
    public function destroy(Currency $currency)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        // Don't allow deletion of current currency
        if ($currency->is_current) {
            return redirect()->route('currencies.index')
                ->with('error', 'Cannot delete the current currency. Please set another currency as current first.');
        }

        $currency->delete();

        return redirect()->route('currencies.index')->with('success', 'Currency deleted successfully.');
    }

    /**
     * Set a currency as current (Admin only)
     */
    public function setCurrent(Request $request, $id)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $currency = Currency::setCurrent($id);

        return redirect()->route('currencies.index')
            ->with('success', "Currency changed to {$currency->name} ({$currency->symbol})");
    }

    /**
     * Toggle currency active status (Admin only)
     */
    public function toggleStatus($id)
    {
        // Only admin can access
        if (!Auth::user()->hasRole('admin') && !Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $currency = Currency::findOrFail($id);
        $currency->update(['is_active' => !$currency->is_active]);

        $status = $currency->is_active ? 'activated' : 'deactivated';
        return redirect()->route('currencies.index')
            ->with('success', "Currency {$status} successfully");
    }

    /**
     * Get currency by country name (API)
     */
    public function getByCountry($countryName)
    {
        $currency = Currency::getByCountryName($countryName);
        
        if ($currency) {
            return response()->json([
                'success' => true,
                'currency' => [
                    'id' => $currency->id,
                    'name' => $currency->name,
                    'code' => $currency->code,
                    'symbol' => $currency->symbol,
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Currency not found for this country'
        ], 404);
    }
}
