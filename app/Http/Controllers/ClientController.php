<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class ClientController extends Controller
{
    /**
     * Display a listing of the clients.
     */
    public function index(Request $request)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        $query = User::role('client')
            ->with(['company', 'projects'])
            ->where('company_id', Auth::user()->company_id ?? null);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $clients = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('clients.index', compact('clients'));
    }

    /**
     * Show the form for creating a new client.
     */
    public function create()
    {
        return view('clients.create');
    }

    /**
     * Store a newly created client in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',

        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check subscription user limit
        $user = Auth::user();
        if ($user && $user->company_id) {
            $company = \App\Models\Company::find($user->company_id);
            if ($company) {
                // For partner companies, check owner company's limit
                $mainCompany = $company->getMainCompany();
                
                if (!$mainCompany->canAddUser()) {
                    $subscription = $mainCompany->getCurrentSubscription();
                    $maxUsers = $subscription ? $subscription->plan->max_users : 0;
                    $companyName = $company->isPartnerCompany() ? 'owner company' : 'your company';
                    return redirect()->back()
                        ->with('error', "You have reached the maximum user limit ({$maxUsers} users) for {$companyName}'s subscription plan. Please upgrade your plan to add more users.")
                        ->withInput();
                }
            }
        }

        $client = User::create([
            'company_id' => Auth::user()->company_id ?? null,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'is_active' => true,
        ]);

        // Ensure 'client' role exists, then assign it
        $clientRole = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $client->assignRole($clientRole);

        return redirect()->route('clients.index')
            ->with('success', 'Client created successfully.');
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit(User $client)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        // Ensure client belongs to user's company and has client role
        if ($client->company_id !== Auth::user()->company_id || !$client->hasRole('client')) {
            return redirect()->route('clients.index')
                ->with('error', 'Unauthorized access.');
        }

        return view('clients.edit', compact('client'));
    }

    /**
     * Update the specified client in storage.
     */
    public function update(Request $request, User $client)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        // Ensure client belongs to user's company and has client role
        if ($client->company_id !== Auth::user()->company_id || !$client->hasRole('client')) {
            return redirect()->route('clients.index')
                ->with('error', 'Unauthorized access.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $client->id . '|max:255',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        // Update password only if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $client->update($data);

        return redirect()->route('clients.index')
            ->with('success', 'Client updated successfully.');
    }

    /**
     * Remove the specified client from storage.
     */
    public function destroy(User $client)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        // Ensure client belongs to user's company and has client role
        if ($client->company_id !== Auth::user()->company_id || !$client->hasRole('client')) {
            return redirect()->route('clients.index')
                ->with('error', 'Unauthorized access.');
        }

        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Client deleted successfully.');
    }

    /**
     * Show the form for assigning projects to a client.
     */
    public function assignProjects(User $client)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        // Load client with all relationships first
        $client = User::with(['company', 'projects'])->findOrFail($client->id);
        
        $currentUser = Auth::user();
        
        // If client doesn't have company_id, assign current user's company_id
        if ($client->company_id === null && $currentUser->company_id !== null) {
            $client->update(['company_id' => $currentUser->company_id]);
            // Reload with relationships after update
            $client = User::with(['company', 'projects'])->findOrFail($client->id);
        }
        
        // Ensure client belongs to user's company (handle null cases and type casting)
        $clientCompanyId = (int) $client->company_id;
        $userCompanyId = (int) $currentUser->company_id;
        
        // If user has company_id (not 0), client must have same company_id
        // If user has no company_id (super-admin with 0 or null), allow access
        // Also allow if both are 0 (null cases)
        if ($userCompanyId > 0 && $clientCompanyId > 0 && $clientCompanyId !== $userCompanyId) {
            return redirect()->route('clients.index')
                ->with('error', 'Unauthorized access. Client company_id: ' . $clientCompanyId . ', Your company_id: ' . $userCompanyId);
        }
        
        // Assign client role if not already assigned
        if (!$client->hasRole('client')) {
            $clientRole = Role::where('name', 'client')->where('guard_name', 'web')->first();
            if ($clientRole) {
                $client->assignRole($clientRole);
            }
        }

        // Get all projects for the company
        $projects = Project::where('company_id', Auth::user()->company_id ?? null)
            ->with(['projectManager', 'company'])
            ->orderBy('name')
            ->get();

        // Ensure client has relationships loaded for the view
        if (!$client->relationLoaded('company')) {
            $client->load('company');
        }
        if (!$client->relationLoaded('projects')) {
            $client->load('projects');
        }

        // Get already assigned project IDs
        $assignedProjectIds = $client->projects->pluck('id')->toArray();

        return view('clients.assign-projects', compact('client', 'projects', 'assignedProjectIds'));
    }

    /**
     * Store/Update assigned projects for a client.
     */
    public function storeAssignedProjects(Request $request, User $client)
    {
        // Ensure 'client' role exists
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        
        $currentUser = Auth::user();
        
        // If client doesn't have company_id, assign current user's company_id
        if ($client->company_id === null && $currentUser->company_id !== null) {
            $client->update(['company_id' => $currentUser->company_id]);
            $client->refresh(); // Reload the model to get updated company_id
        }
        
        // Ensure client belongs to user's company (handle null cases and type casting)
        $clientCompanyId = (int) $client->company_id;
        $userCompanyId = (int) $currentUser->company_id;
        
        // If user has company_id (not 0), client must have same company_id
        // If user has no company_id (super-admin with 0 or null), allow access
        // Also allow if both are 0 (null cases)
        if ($userCompanyId > 0 && $clientCompanyId > 0 && $clientCompanyId !== $userCompanyId) {
            return redirect()->route('clients.index')
                ->with('error', 'Unauthorized access. Client company_id: ' . $clientCompanyId . ', Your company_id: ' . $userCompanyId);
        }
        
        // Assign client role if not already assigned
        if (!$client->hasRole('client')) {
            $clientRole = Role::where('name', 'client')->where('guard_name', 'web')->first();
            if ($clientRole) {
                $client->assignRole($clientRole);
            }
        }

        $validator = Validator::make($request->all(), [
            'project_ids' => 'nullable|array',
            'project_ids.*' => 'exists:projects,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Sync projects (replace existing assignments)
        $projectIds = $request->project_ids ?? [];
        
        // Ensure all projects belong to the company
        $validProjectIds = Project::where('company_id', Auth::user()->company_id ?? null)
            ->whereIn('id', $projectIds)
            ->pluck('id')
            ->toArray();

        $client->projects()->sync($validProjectIds);

        return redirect()->route('clients.index')
            ->with('success', 'Projects assigned successfully.');
    }
}

