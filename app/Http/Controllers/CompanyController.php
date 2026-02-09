<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Base query
        $query = User::with('company');

        if ($user->hasRole('super-admin')) {
            // Super-admin: show all customers and admins
            $query->where(function ($q) {
                // Customers with null company_id
                $q->whereHas('roles', function ($r) {
                    $r->where('name', 'customer');
                })->whereNull('company_id');
            })->orWhere(function ($q) {
                // Admins with set company_id
                $q->whereHas('roles', function ($r) {
                    $r->where('name', 'admin');
                })->whereNotNull('company_id');
            });
        } else {
            // Others: Only 'partner' type
            $query->where(function ($q) {
                // Customers with null company_id and type = partner
                $q->whereHas('roles', function ($r) {
                    $r->where('name', 'partner');
                })->whereNull('company_id')->where('type', 'partner');
            })->orWhere(function ($q) {
                // Admins with company_id and type = partner
                $q->whereHas('roles', function ($r) {
                    $r->where('name', 'admin');
                })->whereNotNull('company_id')->where('type', 'partner');
            });
        }

        // Apply search filter (for both cases)
        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $customers = $query->where('type', 'company')->orderBy('name')->paginate(10)->withQueryString();

        return view('customer.manage', compact('customers'));
    }

    public function partners(Request $request)
    {
        $user = auth()->user();
        
        // Base query with company relation
        $query = User::with('company')->where('type', 'partner');
        
        // Filter by company: only show partners whose company's parent_company_id matches current user's company_id
        // Exclude partners whose company has parent_company_id = null
        if ($user->company_id) {
            $query->whereHas('company', function($q) use ($user) {
                $q->where('parent_company_id', $user->company_id)
                  ->whereNotNull('parent_company_id');
            });
        } else {
            // If user has no company_id, return empty results
            $query->whereRaw('1 = 0');
        }
    
        // Apply search filter
        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
            });
        }
    
        $customers = $query->orderBy('name')
                           ->paginate(10)
                           ->withQueryString();
    
        return view('customer.manage', compact('customers'));
    }
    
}
