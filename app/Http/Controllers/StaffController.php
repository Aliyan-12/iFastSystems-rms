<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request; 
use App\Models\User;
use App\Models\Skill;
use App\Models\Team;
use App\Models\Project;
use App\Models\ResourceAllocation;
use App\Notifications\SkillNotification;
use App\Services\EmailTemplateService;
use App\Helpers\MailSettingsHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    $query = User::where('company_id', auth()->user()->company_id ?? null)
                 ->whereHas('roles', function ($q) {
                     $q->where('name', '!=', 'super-admin');
                     $q->where('name', '!=', 'admin');
                 })
                 ->with(['roles', 'teams.resourceManager', 'resourceManager']);

    $user = auth()->user();

    // Project Manager Head: Show only Project Managers
    if ($user->hasRole('Project Manager Head')) {
        $query->whereHas('roles', function ($q) {
            $q->where('name', 'Project Manager');
        });
    }

    // RM Head users sirf admin ko dikhne chahiye
    if (!$user->hasRole('admin') || $user->type === 'partner') {
        $query->whereDoesntHave('roles', function ($q) {
            $q->where('name', 'RM Head');
        });
    }

    // 👤 Agar user Resource Manager hai -> apna record exclude karo
    if ($user->hasRole('Resource Manager')) {
        $query->where('id', '!=', $user->id);
    }

    // Resource Manager: Show only members of teams they manage (not directly assigned resources)
    if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
        $query->whereHas('teams', function($teamQuery) use ($user) {
            $teamQuery->where('resource_manager_id', $user->id);
        });
    }

    // 🔍 Search functionality
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    // 🎭 Filter by role (Spatie roles)
    if ($request->filled('role')) {
        $query->whereHas('roles', function ($q) use ($request) {
            $q->where('name', $request->role);
        });
    }

    // 📄 Pagination
    $staff = $query->orderBy('created_at', 'desc')
                   ->paginate($request->get('per_page', 10));

    // Get teams - Resource Manager sees only their teams
    $teamsQuery = Team::where('company_id', $user->company_id ?? null)
        ->with('resourceManager'); // Load resource manager relationship
    if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
        $teamsQuery->where('resource_manager_id', $user->id);
    }
    $teams = $teamsQuery->get();

    return view('resources.staff', compact('staff','teams'));
}


    /**
     * Bulk import staff
     */
    public function bulkImport(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'staff' => 'required|array',
                'staff.*.name' => 'required|string|max:255',
                'staff.*.email' => 'required|email|max:255',
                'staff.*.role' => 'required|string',
                'staff.*.password' => 'nullable|string|min:8', // Password is optional (default used if empty)
                'staff.*.per_hour_rate' => 'nullable|numeric',
            ]);

            $importedCount = 0;
            $skippedCount = 0;
            $user = Auth::user();
            $companyId = $user->company_id;

            // Check if user unauthorized
            if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
                 return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Admin, RM Head or Project Manager Head can create staff.'
                ], 403);
            }

            foreach ($request->staff as $row) {
                // Check if email already exists
                if (User::where('email', $row['email'])->exists()) {
                    $skippedCount++;
                    continue;
                }

                // Determine password: provided > default
                $password = !empty($row['password']) ? $row['password'] : 'password123';

                // Default data
                $data = [
                    'company_id' => $companyId,
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'password' => Hash::make($password),
                    'per_hour_rate' => $row['per_hour_rate'] ?? null,
                    'country' => $row['country'] ?? null,
                    'city' => $row['city'] ?? null,
                    'address' => $row['address'] ?? null,
                    'is_active' => true,
                    'type' => $user->type === 'company' ? 'in-house' : ($user->type === 'partner' ? 'external' : null),
                ];

                // Assign Resource Manager
                if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
                    $data['resource_manager_id'] = $user->id;
                }

                // Create user
                $newStaff = User::create($data);

                // Assign role (validate role first or use default)
                $roleName = trim($row['role']);
                // Check if role exists
                if (!Role::where('name', $roleName)->exists()) {
                    $roleName = 'Team'; // Default fallback
                }
                $newStaff->assignRole($roleName);

                // If role is 'Team', assign default availability
                if ($roleName === 'Team') {
                     $daysOfWeek = ['monday'=>true,'tuesday'=>true,'wednesday'=>true,'thursday'=>true,'friday'=>true,'saturday'=>false,'sunday'=>false];
                     foreach ($daysOfWeek as $day => $isAvailable) {
                        $newStaff->availableHours()->create([
                            'day' => $day,
                            'status' => $isAvailable ? 'available' : 'unavailable',
                            'available_from' => $isAvailable ? '09:00' : null,
                            'available_to' => $isAvailable ? '17:00' : null,
                        ]);
                    }
                }
                
                $importedCount++;
            }

            return response()->json([
                'success' => true,
                'imported_count' => $importedCount,
                'skipped_count' => $skippedCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = auth()->user();
        
        // Only Admin, RM Head or Project Manager Head can create staff
        if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
            abort(403, 'Unauthorized. Only Admin, RM Head or Project Manager Head can create staff.');
        }
        
        if($user->hasRole('admin')){
        $roles = Role::whereNotIn('name', ['super-admin', 'customer','admin'])
             ->pluck('name', 'id');
            }else{
                $roles = Role::whereNotIn('name', ['super-admin', 'customer','admin','RM Head'])
                ->pluck('name', 'id');
            }
        
        $countries = \App\Models\Country::active()->orderBy('name')->get();

        // Get resource managers for assignment (only if RM Head or Admin)
        $resourceManagers = collect();
        if ($user->hasRole('RM Head') || ($user->hasRole('admin') && $user->type !== 'partner')) {
            $resourceManagers = User::role('Resource Manager')
                ->where('company_id', $user->company_id ?? null)
                ->orderBy('name')
                ->get();
        }

        return view('resources.staff-create', compact('roles', 'countries', 'resourceManagers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'per_hour_rate' => 'nullable|string|max:500',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:500',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'role' => 'required',
            'resource_manager_id' => 'nullable|exists:users,id',
        ]);
    
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Only Admin, RM Head or Project Manager Head can create staff
        $user = auth()->user();
        if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
            return redirect()->back()
                ->with('error', 'Unauthorized. Only Admin, RM Head or Project Manager Head can create staff.')
                ->withInput();
        }
        
        // Check subscription user limit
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
    
        // Get country and city names from IDs
        $countryName = null;
        $cityName = null;
        
        if ($request->country_id) {
            $country = \App\Models\Country::find($request->country_id);
            $countryName = $country ? $country->name : null;
        }
        
        if ($request->city_id) {
            $city = \App\Models\City::find($request->city_id);
            $cityName = $city ? $city->name : null;
        }

        $user = auth()->user();
        $data = [
            'company_id' => $user->company_id ?? null,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'per_hour_rate' => $request->per_hour_rate,
            'country' => $countryName,
            'city' => $cityName,
            'address' => $request->address,
            'is_active' => $request->has('is_active') ? true : true,
            'type' => $user->type === 'company' ? 'in-house' : ($user->type === 'partner' ? 'external' : null),
        ];

        // If Resource Manager (not RM Head) creates a user, assign themselves as resource manager
        if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
            $data['resource_manager_id'] = $user->id;
        } elseif ($request->filled('resource_manager_id')) {
            // RM Head or Admin can assign any Resource Manager
            $data['resource_manager_id'] = $request->resource_manager_id;
        }
    
        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->store('staff/profile_images', 'public');
            $data['profile_image'] = $imagePath;
        }
    
        // Create user
        $staff = User::create($data);
    
        // Assign role
        $staff->assignRole($request->role);
    
        // 👉 If role is 'Team', assign Mon–Fri 9 to 5 availability
        if ($request->role === 'Team') {
            $daysOfWeek = [
                'monday' => true,
                'tuesday' => true,
                'wednesday' => true,
                'thursday' => true,
                'friday' => true,
                'saturday' => false,
                'sunday' => false,
            ];
        
            foreach ($daysOfWeek as $day => $isAvailable) {
                $staff->availableHours()->create([
                    'day' => $day,
                    'status' => $isAvailable ? 'available' : 'unavailable', // or true/false if using boolean
                    'available_from' => $isAvailable ? '09:00' : null,
                    'available_to' => $isAvailable ? '17:00' : null,
                    'reason' => null,
                ]);
            }
        }
    
        return redirect()->route('staff.index')
            ->with('success', 'Staff member created successfully.');
    }
    

    /**
     * Display the specified resource.
     */
    public function show(User $staff)
    {
        $staff = User::find($staff->id);
     
        // PM Head can only view Project Managers
        if (auth()->user()->hasRole('Project Manager Head') && !$staff->hasRole('Project Manager')) {
            abort(403, 'Unauthorized access.');
        }

        $skills = Skill::with([
            'equipment:id,name,category_id', 
            'equipment.category:id,name', 
            'service:id,name,category_id,parent_service_id',
            'service.category:id,name',
            'service.parentService:id,name',
            'service.equipments:id,name'
        ])
        ->where('user_id', $staff->id)
        ->get();

        return view('resources.staff-show', compact('staff', 'skills'));
    
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $staff)
    {
        $user = auth()->user();
        
        // Only Admin, RM Head or Project Manager Head can edit staff
        if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
            abort(403, 'Unauthorized. Only Admin, RM Head or Project Manager Head can edit staff.');
        }
    
        $staff = User::find($staff->id);

        // PM Head can only edit Project Managers
        if ($user->hasRole('Project Manager Head') && !$staff->hasRole('Project Manager')) {
            abort(403, 'Unauthorized access.');
        }

        $roles = Role::whereNotIn('name', ['super-admin', 'customer'])
             ->pluck('name', 'id');
        
        $countries = \App\Models\Country::active()->orderBy('name')->get();
        
        // Find current country and city IDs based on names
        $currentCountryId = null;
        $currentCityId = null;
        
        if ($staff->country) {
            $currentCountry = \App\Models\Country::where('name', $staff->country)->first();
            
            // Try aliases if exact match fails
            if (!$currentCountry) {
                $aliases = [
                    'USA' => 'United States',
                    'UK' => 'United Kingdom',
                    'Great Britain' => 'United Kingdom',
                    'UAE' => 'United Arab Emirates',
                ];
                
                if (array_key_exists($staff->country, $aliases)) {
                    $currentCountry = \App\Models\Country::where('name', $aliases[$staff->country])->first();
                }
            }
            
            $currentCountryId = $currentCountry ? $currentCountry->id : null;
        }
        
        if ($staff->city) {
            $currentCity = \App\Models\City::where('name', $staff->city)->first();
            
             // Try strict search if direct name fails (sometimes "Paris" vs "Paris, France") 
            if (!$currentCity && $currentCountryId) {
                 $currentCity = \App\Models\City::where('country_id', $currentCountryId)
                                    ->where('name', 'LIKE', '%' . $staff->city . '%')
                                    ->first();
            }

            $currentCityId = $currentCity ? $currentCity->id : null;
        }

        // Get resource managers for assignment (only if RM Head or Admin)
        $resourceManagers = collect();
        if ($user->hasRole('RM Head') || ($user->hasRole('admin') && $user->type !== 'partner')) {
            $resourceManagers = User::role('Resource Manager')
                ->where('company_id', $user->company_id ?? null)
                ->orderBy('name')
                ->get();
        }
        
        return view('resources.staff-edit', compact('staff', 'roles', 'countries', 'currentCountryId', 'currentCityId', 'resourceManagers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $staff)
    {
        $user = auth()->user();
        
        // Only Admin, RM Head or Project Manager Head can update staff
        if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
            return redirect()->back()
                ->with('error', 'Unauthorized. Only Admin, RM Head or Project Manager Head can update staff.')
                ->withInput();
        }

        $staff = User::find($staff->id);

        // PM Head can only update Project Managers
        if ($user->hasRole('Project Manager Head') && !$staff->hasRole('Project Manager')) {
            return redirect()->back()->with('error', 'Unauthorized access.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id)
            ],
             'per_hour_rate' => 'nullable|string|max:500',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:500',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'resource_manager_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Get country and city names from IDs
        $countryName = null;
        $cityName = null;
        
        if ($request->country_id) {
            $country = \App\Models\Country::find($request->country_id);
            $countryName = $country ? $country->name : null;
        }
        
        if ($request->city_id) {
            $city = \App\Models\City::find($request->city_id);
            $cityName = $city ? $city->name : null;
        }

        $user = auth()->user();
        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'country' => $countryName,
            'city' => $cityName,
             'per_hour_rate' => $request->per_hour_rate,
            'address' => $request->address,
            'role' => $request->role,
            'is_active' => $request->has('is_active') ? true : false,
        ];

        // Update resource manager if RM Head or Admin
        if (($user->hasRole('RM Head') || ($user->hasRole('admin') && $user->type !== 'partner')) && $request->filled('resource_manager_id')) {
            $data['resource_manager_id'] = $request->resource_manager_id;
        } elseif ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
            // Resource Manager can only assign themselves
            $data['resource_manager_id'] = $user->id;
        }

    
        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            // Delete old image if exists
            if ($staff->profile_image) {
                Storage::disk('public')->delete($staff->profile_image);
            }
            
            $imagePath = $request->file('profile_image')->store('staff/profile_images', 'public');
            $data['profile_image'] = $imagePath;
        }

        $staff->update($data);

        return redirect()->route('staff.index')
            ->with('success', 'Staff member updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $staff)
    {
        $user = auth()->user();
        
        // Only Admin, RM Head or Project Manager Head can delete staff
        if (!$user->hasRole('admin') && !$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head')) {
            return redirect()->back()
                ->with('error', 'Unauthorized. Only Admin, RM Head or Project Manager Head can delete staff.');
        }
        $staff = User::find($staff->id);

        // PM Head can only delete Project Managers
        if ($user->hasRole('Project Manager Head') && !$staff->hasRole('Project Manager')) {
            return redirect()->back()->with('error', 'Unauthorized access.');
        }
        
        // Check if staff is assigned to any in-progress or planned projects
        $projects = Project::whereIn('status', ['in_progress', 'planned'])
            ->whereNotNull('work_plan')
            ->get();
        
        $inProgressProjects = [];
        $plannedProjects = [];
        
        foreach ($projects as $project) {
            $workPlan = $project->work_plan ?? [];
            if (is_array($workPlan)) {
                foreach ($workPlan as $task) {
                    if (is_array($task) && isset($task['assigned_user_id']) && $task['assigned_user_id'] == $staff->id) {
                        $taskStatus = $task['status'] ?? 'todo';
                        // Check if task is not completed
                        if ($taskStatus !== 'completed') {
                            if ($project->status === 'in_progress') {
                                $inProgressProjects[] = $project->name;
                            } elseif ($project->status === 'planned') {
                                $plannedProjects[] = $project->name;
                            }
                            break; // Found at least one assignment in this project
                        }
                    }
                }
            }
        }
        
        // Also check ResourceAllocation table for in-progress projects
        $activeAllocations = ResourceAllocation::where('user_id', $staff->id)
            ->whereHas('project', function($query) {
                $query->where('status', 'in_progress');
            })
            ->exists();
        
        // Block deletion if assigned to in-progress projects
        if (!empty($inProgressProjects) || $activeAllocations) {
            $projectNames = !empty($inProgressProjects) ? implode(', ', array_unique($inProgressProjects)) : '';
            $message = 'Cannot delete staff member. They are currently assigned to in-progress project(s): ' . $projectNames;
            if ($activeAllocations && empty($inProgressProjects)) {
                $message = 'Cannot delete staff member. They have active resource allocations in in-progress projects.';
            }
            
            return redirect()->route('staff.index')
                ->with('error', $message);
        }
        
        // Warn if assigned to planned projects - but allow deletion after warning
        if (!empty($plannedProjects)) {
            $projectNames = implode(', ', array_unique($plannedProjects));
            
            // Check if user confirmed the deletion despite planned projects
            if (!request()->has('confirm_delete')) {
                // Store planned projects info in session for view
                session()->flash('planned_projects_warning', [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->name,
                    'projects' => $plannedProjects,
                    'message' => 'This staff member is assigned to planned project(s): ' . $projectNames . '. They will be automatically unassigned from these projects if you proceed with deletion.'
                ]);
                
                return redirect()->route('staff.index')
                    ->with('warning', 'This staff member is assigned to planned project(s). Please confirm deletion below.');
            }
            
            // If confirmed, remove staff from planned projects before deletion
            foreach ($projects as $project) {
                if ($project->status === 'planned' && in_array($project->name, $plannedProjects)) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan)) {
                        $updated = false;
                        foreach ($workPlan as $index => $task) {
                            if (is_array($task) && isset($task['assigned_user_id']) && $task['assigned_user_id'] == $staff->id) {
                                $task['assigned_user_id'] = null;
                                $workPlan[$index] = $task;
                                $updated = true;
                            }
                        }
                        if ($updated) {
                            $project->work_plan = $workPlan;
                            $project->save();
                        }
                    }
                }
            }
        }
        
        // Delete profile image if exists
        if ($staff->profile_image) {
            Storage::disk('public')->delete($staff->profile_image);
        }
        
        $staff->delete();

        $successMessage = 'Staff member deleted successfully.';
        if (!empty($plannedProjects)) {
            $successMessage .= ' Staff has been automatically unassigned from planned project(s).';
        }

        return redirect()->route('staff.index')
            ->with('success', $successMessage);
    }

    /**
     * Toggle the active status of the staff member
     */
    public function toggleStatus(User $staff)
    {
        $staff = User::find($staff->id);

        $staff->update(['is_active' => !$staff->is_active]);

        $status = $staff->is_active ? true : false;
        return redirect()->route('staff.index')
            ->with('success', "Staff member {$status} successfully.");
    }

    /**
     * Update staff role
     */
    public function updateRole(Request $request, Staff $staff)
    {
        $this->authorize('update', $staff);

        $validator = Validator::make($request->all(), [
            'role' => 'required|string|in:' . implode(',', Staff::getAvailableRoles()),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid role selected.'
            ], 400);
        }

        $staff->update(['role' => $request->role]);

        return response()->json([
            'success' => true,
            'message' => 'Role updated successfully.',
            'new_role' => $staff->role
        ]);
    }

    /**
     * Get staff data for API
     */
    public function getStaffData(Request $request)
    {
        $query = Staff::where('company_id', auth()->user()->company_id ?? null);

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $staff = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $staff
        ]);
    }

    /**
     * Get available teams for a staff member
     */
    public function getAvailableTeams(User $staff)
    {
        try {
            // Get teams that the staff member is not already part of
            $availableTeams = Team::where('company_id', auth()->user()->company_id ?? null)
                ->whereDoesntHave('users', function ($query) use ($staff) {
                    $query->where('user_id', $staff->id);
                })
                ->with('resourceManager')
                ->get();

            return response()->json([
                'success' => true,
                'teams' => $availableTeams
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getAvailableTeams: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading teams: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add staff member to a team
     */
    public function addToTeam(Request $request, User $staff)
    {
        $request->validate([
            'team_id' => 'required|exists:teams,id'
        ]);

        try {
            $team = Team::findOrFail($request->team_id);
            
            // Check if staff is already in this team
            if ($team->users()->where('user_id', $staff->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Staff member is already part of this team'
                ], 422);
            }

            // Add staff to team
            $team->users()->attach($staff->id);

            return response()->json([
                'success' => true,
                'message' => "{$staff->name} has been successfully added to {$team->name} team"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error adding staff to team: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Simple team assignment - just staff_id and team_id
     */
    public function assignTeam(Request $request)
    {
    
        $request->validate([
            'staff_id' => 'required|exists:users,id',
            'team_id' => 'required|exists:teams,id'
        ]);

        try {
            $staff = User::findOrFail($request->staff_id);
            $team = Team::findOrFail($request->team_id);
            
            // Check if staff is already in this team
            if ($team->users()->where('user_id', $staff->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Staff member is already part of this team'
                ], 422);
            }

            // Add staff to team
            $team->users()->attach($staff->id);

            return response()->json([
                'success' => true,
                'message' => "{$staff->name} has been successfully added to {$team->name} team"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error adding staff to team: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approveskills($id)
{
    try {
        $skill = Skill::with(['service', 'equipment', 'user'])->findOrFail($id);
        $skill->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now()
        ]);

        // Send notification and email to resource
        if ($skill->user) {
            $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
            $level = ucfirst($skill->level ?? 'N/A');
            
            // Send notification
            $notification = new \App\Notifications\SkillNotification(
                'skill_approved',
                'Skill Approved',
                "Your skill '{$skillName}' (Level: {$level}) has been approved by your Resource Manager.",
                $skill,
                $skill->user,
                route('profile.show', ['tab' => 'skills']),
                'mdi:check-circle',
                'success'
            );
            
            try {
                $skill->user->notify($notification);
            } catch (\Exception $e) {
                \Log::error('Failed to send skill approval notification: ' . $e->getMessage());
            }
            
            // Send email
            $this->sendSkillEmail(
                collect([$skill->user]),
                "Skill Approved: {$skillName}",
                "Your skill has been approved by your Resource Manager:\n\n" .
                "Skill: {$skillName}\n" .
                "Level: {$level}\n" .
                "Type: " . ucfirst($skill->skill_type) . "\n\n" .
                "Your skill is now active and visible to project managers.",
                $skill,
                $skill->user
            );
        }

        return back()->with('success', 'Skill approved successfully!');
    } catch (\Exception $e) {
        return back()->with('error', 'Something went wrong: ' . $e->getMessage());
    }
}

    /**
     * Bulk approve skills for a staff member (Resource Manager only).
     */
    public function bulkApproveSkills(Request $request, User $staff)
    {
        $request->validate([
            'skill_ids' => 'required|array',
            'skill_ids.*' => 'required|integer|exists:skills,id',
        ]);

        $skillIds = $request->input('skill_ids', []);
        $skills = Skill::with(['service', 'equipment', 'user'])
            ->whereIn('id', $skillIds)
            ->where('user_id', $staff->id)
            ->where('approval_status', 'pending')
            ->get();

        $approved = 0;
        foreach ($skills as $skill) {
            $skill->update([
                'approval_status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            if ($skill->user) {
                $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
                $level = ucfirst($skill->level ?? 'N/A');
                try {
                    $notification = new SkillNotification(
                        'skill_approved',
                        'Skill Approved',
                        "Your skill '{$skillName}' (Level: {$level}) has been approved by your Resource Manager.",
                        $skill,
                        $skill->user,
                        route('profile.show', ['tab' => 'skills']),
                        'mdi:check-circle',
                        'success'
                    );
                    $skill->user->notify($notification);
                } catch (\Exception $e) {
                    \Log::error('Failed to send skill approval notification: ' . $e->getMessage());
                }
                $this->sendSkillEmail(
                    collect([$skill->user]),
                    "Skill Approved: {$skillName}",
                    "Your skill has been approved by your Resource Manager:\n\nSkill: {$skillName}\nLevel: {$level}\nType: " . ucfirst($skill->skill_type) . "\n\nYour skill is now active and visible to project managers.",
                    $skill,
                    $skill->user
                );
            }
            $approved++;
        }
        $message = $approved === 0 ? 'No pending skills selected to approve.' : $approved . ' skill(s) approved successfully.';
        return redirect()->route('staff.show', $staff)->with('success', $message);
    }

    /**
     * Bulk update skill level for a staff member (Resource Manager only).
     * Accepts per-skill levels: skills[][id], skills[][level].
     */
    public function bulkUpdateSkills(Request $request, User $staff)
    {
        $request->validate([
            'skills' => 'required|array',
            'skills.*.id' => 'required|integer|exists:skills,id',
            'skills.*.level' => 'required|in:beginner,intermediate,advanced',
        ]);

        $skillsPayload = $request->input('skills', []);
        $levelMap = collect($skillsPayload)->keyBy('id')->map(fn ($s) => $s['level'])->filter()->all();
        $skillIds = array_keys($levelMap);

        $skills = Skill::with(['service', 'equipment', 'user'])
            ->whereIn('id', $skillIds)
            ->where('user_id', $staff->id)
            ->get();

        $updated = 0;
        foreach ($skills as $skill) {
            $level = $levelMap[$skill->id] ?? $skill->level;
            $skill->update([
                'level' => $level,
                'approval_status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            if ($skill->user) {
                $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
                $newLevel = ucfirst($level);
                try {
                    $notification = new SkillNotification(
                        'skill_updated',
                        'Skill Updated',
                        "Your skill '{$skillName}' has been updated. New level: {$newLevel}.",
                        $skill,
                        $skill->user,
                        route('profile.show', ['tab' => 'skills']),
                        'mdi:update',
                        'info'
                    );
                    $skill->user->notify($notification);
                } catch (\Exception $e) {
                    \Log::error('Failed to send skill update notification: ' . $e->getMessage());
                }
                $this->sendSkillEmail(
                    collect([$skill->user]),
                    "Skill Updated: {$skillName}",
                    "Your skill has been updated by your Resource Manager:\n\nSkill: {$skillName}\nNew level: {$newLevel}\nType: " . ucfirst($skill->skill_type),
                    $skill,
                    $skill->user
                );
            }
            $updated++;
        }
        $message = $updated === 0 ? 'No skills selected to update.' : $updated . ' skill(s) updated successfully.';
        return redirect()->route('staff.show', $staff)->with('success', $message);
    }

    /**
     * Send skill-related email
     */
    private function sendSkillEmail($recipients, $subject, $message, $skill = null, $user = null)
    {
        try {
            if (empty($recipients)) {
                return;
            }

            // Normalize recipients to a simple array of email addresses
            $emails = collect($recipients)
                ->filter(function ($recipient) {
                    return $recipient && !empty($recipient->email);
                })
                ->pluck('email')
                ->unique()
                ->values()
                ->all();

            if (empty($emails)) {
                return;
            }

            // Apply email settings for user's company
            $companyId = $user ? $user->company_id : Auth::user()->company_id;
            if ($companyId) {
                MailSettingsHelper::applyByCompanyId($companyId);
            }

            // Get company for template variables
            $company = null;
            if ($user && $user->company) {
                $company = $user->company;
            } elseif (Auth::user() && Auth::user()->company) {
                $company = Auth::user()->company;
            }

            $variables = [
                'subject' => $subject,
                'body' => nl2br(e($message)),
                'company_name' => $company ? $company->name : '',
            ];

            EmailTemplateService::send($emails, 'generic_notification', $variables, $companyId);
        } catch (\Exception $e) {
            \Log::error('Skill email notification error: ' . $e->getMessage());
        }
    }

    /**
     * Reassign resource manager for a user (shuffle)
     */
    public function reassignResourceManager(Request $request, User $staff)
    {
        $user = Auth::user();

        // Only allow RM Head, Admin, or Resource Manager to reassign
        if (
            !$user->hasRole('RM Head') &&
            !($user->hasRole('admin') && $user->type !== 'partner') &&
            !$user->hasRole('Resource Manager')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only RM Head, Admin, or Resource Manager can reassign resource managers.'
            ], 403);
        }

        $data = $request->validate([
            'new_rm_id' => 'nullable|exists:users,id',
            'mode' => 'required|in:temporary,permanent,remove'
        ]);

        // If removing resource manager
        if ($data['mode'] === 'remove') {
            $staff->resource_manager_id = null;
            $staff->save();

            return response()->json([
                'success' => true,
                'message' => 'Resource manager removed successfully.'
            ]);
        }

        // Validate new RM exists and has Resource Manager role
        $newRm = User::findOrFail($data['new_rm_id']);
        if (!$newRm->hasRole('Resource Manager')) {
            return response()->json([
                'success' => false,
                'message' => 'Selected user is not a Resource Manager.'
            ], 422);
        }

        $oldRmId = $staff->resource_manager_id;

        if ($data['mode'] === 'permanent') {
            $staff->resource_manager_id = $data['new_rm_id'];
        } else {
            // Temporary: For now, we'll just update it (can be enhanced later with temporary tracking)
            $staff->resource_manager_id = $data['new_rm_id'];
        }

        $staff->save();

        return response()->json([
            'success' => true,
            'message' => 'Resource manager updated successfully.',
            'resource_manager' => $staff->load('resourceManager')->resourceManager
        ]);
    }

    /**
     * Display a listing of Resource Managers (for RM Head)
     */
    public function resourceManagersIndex(Request $request)
    {
        $user = auth()->user();
        
        // Only RM Head can access this
        if (!$user->hasRole('RM Head')) {
            abort(403, 'Unauthorized. Only RM Head can access this page.');
        }

        $query = User::role('Resource Manager')
            ->where('company_id', $user->company_id ?? null)
            ->with(['managedResources', 'managedTeams', 'company'])
            ->orderBy('created_at', 'desc');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $resourceManagers = $query->paginate($request->get('per_page', 10));

        return view('resources.resource-managers.index', compact('resourceManagers'));
    }

    /**
     * Show the form for creating a new Resource Manager
     */
    public function resourceManagersCreate()
    {
        $user = auth()->user();
        
        // Only RM Head can access this
        if (!$user->hasRole('RM Head')) {
            abort(403, 'Unauthorized. Only RM Head can create Resource Managers.');
        }

        $countries = \App\Models\Country::active()->orderBy('name')->get();

        return view('resources.resource-managers.create', compact('countries'));
    }

    /**
     * Store a newly created Resource Manager
     */
    public function resourceManagersStore(Request $request)
    {
        $user = auth()->user();
        
        // Only RM Head can access this
        if (!$user->hasRole('RM Head')) {
            abort(403, 'Unauthorized. Only RM Head can create Resource Managers.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'per_hour_rate' => 'nullable|string|max:500',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'address' => 'nullable|string|max:500',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Get country and city names from IDs
        $countryName = null;
        $cityName = null;
        
        if ($request->country_id) {
            $country = \App\Models\Country::find($request->country_id);
            $countryName = $country ? $country->name : null;
        }
        
        if ($request->city_id) {
            $city = \App\Models\City::find($request->city_id);
            $cityName = $city ? $city->name : null;
        }

        $data = [
            'company_id' => $user->company_id ?? null,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'per_hour_rate' => $request->per_hour_rate,
            'country' => $countryName,
            'city' => $cityName,
            'address' => $request->address,
            'is_active' => true,
            'type' => $user->type === 'company' ? 'in-house' : ($user->type === 'partner' ? 'external' : null),
        ];

        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->store('staff/profile_images', 'public');
            $data['profile_image'] = $imagePath;
        }

        // Create user
        $resourceManager = User::create($data);

        // Assign Resource Manager role
        $resourceManager->assignRole('Resource Manager');

        return redirect()->route('resource-managers.index')
            ->with('success', 'Resource Manager created successfully.');
    }

    /**
     * Reassign resource manager for a team (shuffle)
     */
    public function reassignTeamResourceManager(Request $request, Team $team)
    {
        $user = Auth::user();

        // Only allow RM Head or Admin to reassign team resource managers
        if (
            !$user->hasRole('RM Head') &&
            !($user->hasRole('admin') && $user->type !== 'partner')
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only RM Head or Admin can reassign team resource managers.'
            ], 403);
        }

        $data = $request->validate([
            'new_rm_id' => 'nullable|exists:users,id',
            'mode' => 'required|in:temporary,permanent,remove'
        ]);

        // If removing resource manager
        if ($data['mode'] === 'remove') {
            $team->resource_manager_id = null;
            $team->save();

            return response()->json([
                'success' => true,
                'message' => 'Resource manager removed from team successfully.'
            ]);
        }

        // Validate new RM exists and has Resource Manager role
        $newRm = User::findOrFail($data['new_rm_id']);
        if (!$newRm->hasRole('Resource Manager')) {
            return response()->json([
                'success' => false,
                'message' => 'Selected user is not a Resource Manager.'
            ], 422);
        }

        // Check if new RM is already managing another team (if permanent or if changing RM)
        if ($data['mode'] !== 'remove' && $data['new_rm_id'] != $team->resource_manager_id) {
            $existingTeam = Team::where('resource_manager_id', $data['new_rm_id'])
                ->where('id', '!=', $team->id)
                ->first();
            
            if ($existingTeam) {
                return response()->json([
                    'success' => false,
                    'message' => "This Resource Manager is already managing team '{$existingTeam->name}'. Each Resource Manager can only manage one team at a time."
                ], 422);
            }
        }

        $oldRmId = $team->resource_manager_id;

        if ($data['mode'] === 'permanent') {
            $team->resource_manager_id = $data['new_rm_id'];
        } else {
            // Temporary: For now, we'll just update it
            $team->resource_manager_id = $data['new_rm_id'];
        }

        $team->save();

        return response()->json([
            'success' => true,
            'message' => 'Team resource manager updated successfully.',
            'team' => $team->load('resourceManager')
        ]);
    }

}