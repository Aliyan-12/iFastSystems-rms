<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Company;
use App\Models\Project;
use Spatie\Permission\Models\Role;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $userType = $user->type;
        $search = $request->get('q');

        // Logic to fetch customers/partners
        // If current user is 'company', they see their 'partners'
        // If current user is super-admin or something else, they see all 'company' types as 'clients'
        
        $query = User::query();

        if ($userType == 'company') {
            // Fetch partners for this company
            $query->where('type', 'partner')
                  ->whereHas('company', function($q) use ($user) {
                      $q->where('parent_company_id', $user->company_id);
                  });
        } else {
            // Fetch all company types as clients
            $query->where('type', 'company');
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('company', function($comp) use ($search) {
                      $comp->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $customers = $query->with('company')->latest()->paginate(10);

        return view('customer.manage', compact('customers'));
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6'],
            'status' => ['nullable','boolean'],
        ]);        
        if(auth()->user()->type == 'company'){
            $validated['cust_type'] = 'partner';
        }else{
            $validated['cust_type'] = 'company';
        }
        $isCompany = in_array($validated['cust_type'], ['company', 'partner']);
        
        // Check subscription user limit for the main company (the one creating the partner/customer)
        $currentUser = auth()->user();
        if ($currentUser && $currentUser->company_id) {
            $mainCompany = Company::find($currentUser->company_id);
            if ($mainCompany && !$mainCompany->canAddUser()) {
                $subscription = $mainCompany->getCurrentSubscription();
                $maxUsers = $subscription ? $subscription->plan->max_users : 0;
                return redirect()->back()
                    ->with('error', "You have reached the maximum user limit ({$maxUsers} users) for your subscription plan. Please upgrade your plan to add more users.")
                    ->withInput();
            }
        }
        
        $companyId = null;
        $userName = $isCompany ? ($validated['company_name'] ?? '') : strtok($validated['email'], '@');

        if ($isCompany) {
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('company_logos', 'public');
            }

            // If creating a partner company, link it to the owner company
            $parentCompanyId = null;
            if ($validated['cust_type'] === 'partner' && $currentUser && $currentUser->company_id) {
                $parentCompanyId = $currentUser->company_id;
            }
            
            $company = Company::create([
                'name' => $validated['company_name'] ?? $userName,
                'country' => $validated['country'] ?? null,
                'logo' => $logoPath,
                'parent_company_id' => $parentCompanyId,
                'is_active' => $validated['status'] ?? 1,
            ]);
            $companyId = $company->id;
        }

        $user = User::create([
            'name' => $userName,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'country' => $validated['country'] ?? null,
            'company_id' => $companyId,
            'type' =>  $validated['cust_type'],
            'is_active' => $validated['status'] ?? 1,
        ]);
        $roleName = $isCompany ? 'admin' : 'customer';
        $guardName = config('auth.defaults.guard', 'web');
        Role::findOrCreate($roleName, $guardName);
        $user->assignRole($roleName);
        return back()->with('success', 'Client created successfully');
    }

    public function update(Request $request, User $user)
{
    $validated = $request->validate([
        'company_name' => ['nullable', 'string', 'max:255'],
        'country' => ['nullable', 'string', 'max:255'],
        'logo' => ['nullable', 'image', 'max:2048'],
        'email' => ['nullable','email','unique:users,email,' . $user->id],
        'password' => ['nullable','min:6'],
        'name' => ['nullable','string','max:255'],
        'status' => ['nullable','boolean'],
    ]);

    if(auth()->user()->type == 'company'){
        $validated['cust_type'] = 'partner';
    }else{
        $validated['cust_type'] = 'company';
    }
    $isCompany = in_array($validated['cust_type'], ['company', 'partner']);
    $companyId = null;
    $userName = $isCompany 
        ? ($validated['company_name'] ?? $user->name) 
        : ($validated['name'] ?? strtok($validated['email'] ?? $user->email, '@'));

    if ($isCompany) {
        $logoPath = $user->company?->logo;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('company_logos', 'public');
        }

        if ($user->company_id && $user->company) {
            // Store old status to check if company is being deactivated
            $oldStatus = $user->company->is_active;
            $newStatus = $validated['status'] ?? $user->company->is_active;
            
            // Update existing company
            $user->company->update([
                'name' => $validated['company_name'] ?? $userName,
                'country' => $validated['country'] ?? $user->company->country,
                'logo' => $logoPath,
                'is_active' => $newStatus, // 👈 company ke liye yahan
            ]);
            
            // If company is being deactivated, deactivate only company type users
            if ($oldStatus && !$newStatus) {
                User::where('company_id', $user->company_id)
                    ->where('type', 'company')
                    ->update(['is_active' => false]);
            }
            
            $companyId = $user->company_id;
        } else {
            // Create new company - check subscription limit first
            $currentUser = auth()->user();
            if ($currentUser && $currentUser->company_id) {
                $mainCompany = Company::find($currentUser->company_id);
                if ($mainCompany && !$mainCompany->canAddUser()) {
                    $subscription = $mainCompany->getCurrentSubscription();
                    $maxUsers = $subscription ? $subscription->plan->max_users : 0;
                    return redirect()->back()
                        ->with('error', "You have reached the maximum user limit ({$maxUsers} users) for your subscription plan. Please upgrade your plan to add more users.")
                        ->withInput();
                }
            }
            
            // Create new company
            // If creating a partner company, link it to the owner company
            $parentCompanyId = null;
            if ($validated['cust_type'] === 'partner' && $currentUser && $currentUser->company_id) {
                $parentCompanyId = $currentUser->company_id;
            }
            
            $company = Company::create([
                'name' => $validated['company_name'] ?? $userName,
                'country' => $validated['country'] ?? null,
                'logo' => $logoPath,
                'is_active' => $validated['is_active'] ?? 1, // default active
                'parent_company_id' => $parentCompanyId,
            ]);
            $companyId = $company->id;
        }
    }

    // user update
    $user->update([
        'name' => $userName,
        'email' => $validated['email'] ?? $user->email,
        'password' => isset($validated['password']) ? Hash::make($validated['password']) : $user->password,
        'country' => $validated['country'] ?? $user->country,
        'company_id' => $companyId,
        'type' => $validated['cust_type'],
        'is_active' => !$isCompany ? ($validated['is_active'] ?? $user->is_active) : $user->is_active, // 👈 sirf individual ke liye
    ]);

    return back()->with('success', 'Client updated successfully');
}

    public function toggleStatus(Request $request, User $user)
    {
        $type = strtolower($user->type ?? 'individual');
        
        // Determine the new status we are trying to set
        $newStatus = null;
        if ($type === 'individual') {
            $newStatus = !$user->is_active;
        } else {
            if ($user->company) {
                $newStatus = !$user->company->is_active;
            }
        }

        // If we are deactivating the client, check for blocking projects
        if ($newStatus === false) {
            $hasBlockingProjects = Project::where(function ($query) use ($user) {
                    // Projects where this user is attached as a client
                    $query->whereHas('clients', function ($q) use ($user) {
                        $q->where('users.id', $user->id);
                    });

                    // Also block projects owned by this client's company (for partners/clients as owner)
                    if ($user->company_id) {
                        $query->orWhere('company_id', $user->company_id);
                    }
                })
                ->where(function ($q) {
                    // Block if project itself is in progress OR is in close_win stage
                    $q->where('status', 'in_progress')
                      ->orWhere('stage', 'close_win');
                })
                ->exists();

            if ($hasBlockingProjects) {
                $message = 'This client cannot be deactivated because there are projects in progress or in close win stage.';

                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return back()->with('error', $message);
            }
        }

        // Proceed with existing toggle logic
        if ($type === 'individual') {
            // For individual users, toggle user's is_active
            $user->update(['is_active' => $newStatus]);
        } else {
            // For company/partner, toggle company's is_active
            if ($user->company) {
                $user->company->update(['is_active' => $newStatus]);
                
                // If company is being deactivated, deactivate company type users
                if ($newStatus === false) {
                    User::where('company_id', $user->company_id)
                        ->where('type', 'company')
                        ->update(['is_active' => false]);
                }
            }
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
        }

        return back()->with('success', 'Status updated successfully.');
    }
}