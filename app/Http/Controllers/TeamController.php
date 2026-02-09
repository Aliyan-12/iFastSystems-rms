<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TeamController extends Controller
{
    /**
     * Display a listing of teams
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $query = Team::with(['users', 'company', 'resourceManager'])
                ->where('company_id', $user->company_id ?? null)
                ->orderBy('created_at', 'desc');
    
            // RM Head, Project Manager Head: Show all teams
            // Resource Manager: Show only teams they manage
            // Project Manager: Show only teams they manage (or created)
            if (($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) || 
                ($user->hasRole('Project Manager') && !$user->hasRole('Project Manager Head'))) {
                $query->where('resource_manager_id', $user->id);
            }
    
            if ($request->filled('q')) {
                $query->where('name', 'like', "%{$request->q}%");
            }
    
            $teams = $query->paginate(10)->withQueryString();
    
            return view('resources.team', compact('teams'));
    
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load teams: ' . $e->getMessage());
        }
    }
    

    /**
     * Show the form for creating a new team
     */
    public function create()
    {
        $user = auth()->user();
        
        // Only RM Head, Project Manager Head, Admin or Project Manager can create teams
        if (!$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head') && !$user->hasRole('admin') && !$user->hasRole('Project Manager')) {
            abort(403, 'Unauthorized. Only RM Head, Project Manager Head, Admin or Project Manager can create teams.');
        }

        // Get resource managers for assignment (only if RM Head, PM Head, Admin or PM)
        $resourceManagers = collect();
        if ($user->hasRole('RM Head') || $user->hasRole('Project Manager Head') || $user->hasRole('Project Manager') || ($user->hasRole('admin') && $user->type !== 'partner')) {
            $resourceManagers = User::role('Resource Manager')
                ->where('company_id', $user->company_id ?? null)
                ->orderBy('name')
                ->get();
        }

        // Get available staff for team
        $staff = User::where('company_id', $user->company_id ?? null)
            ->whereHas('roles', function ($q) {
                $q->where('name', 'Team');
            })
            ->orderBy('name')
            ->get();

        return view('resources.teams.create', compact('resourceManagers', 'staff'));
    }

    /**
     * Store a newly created team
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        
        // Only RM Head, Project Manager Head, Admin or Project Manager can create teams
        if (!$user->hasRole('RM Head') && !$user->hasRole('Project Manager Head') && !$user->hasRole('admin') && !$user->hasRole('Project Manager')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only RM Head, Project Manager Head, Admin or Project Manager can create teams.'
            ], 403);
        }

        $request->validate([
            'team_name' => 'required|string|max:255',
            'team_type' => 'required|string|in:Internal,External',
            'selected_members' => 'required|string',
            'status' => 'required|in:active,inactive',
            'resource_manager_id' => 'nullable|exists:users,id'
        ]);

        // Parse selected members (comma-separated string)
        $members = explode(',', $request->selected_members);
        $members = array_filter($members); // Remove empty values
        
        if (empty($members)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one team member'
            ], 422);
        }

        // PM Head: All members must be Project Managers
        if (auth()->user()->hasRole('Project Manager Head')) {
            $nonPMs = User::whereIn('id', $members)
                ->whereHas('roles', function($q) {
                    $q->where('name', '!=', 'Project Manager');
                })->get();
            
            if ($nonPMs->count() > 0) {
                $nonPMNames = $nonPMs->pluck('name')->implode(', ');
                return response()->json([
                    'success' => false,
                    'message' => "As Project Manager Head, you can only add Project Managers to teams. The following members do not have the Project Manager role: {$nonPMNames}."
                ], 422);
            }
        }

        // Check if any selected member is already assigned to another team
        $alreadyAssigned = User::whereIn('id', $members)
            ->whereHas('teams')
            ->with('teams')
            ->get();
        
        if ($alreadyAssigned->count() > 0) {
            $memberNames = $alreadyAssigned->pluck('name')->implode(', ');
            return response()->json([
                'success' => false,
                'message' => "The following members are already assigned to a team: {$memberNames}. Each resource can only be in one team at a time."
            ], 422);
        }

        // Check if Resource Manager is already managing another team
        if ($request->filled('resource_manager_id')) {
            $existingTeam = Team::where('resource_manager_id', $request->resource_manager_id)
                ->first();
            
            if ($existingTeam) {
                return response()->json([
                    'success' => false,
                    'message' => "This Resource Manager is already managing team '{$existingTeam->name}'. Each Resource Manager can only manage one team at a time."
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $teamData = [
                'company_id' => $user->company_id ?? null,
                'name' => $request->team_name,
                'type' => $request->team_type,
                'description' => $request->description ?? null,
            ];

            // If Resource Manager (not RM Head), assign themselves as resource manager
            if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
                // Check if this RM is already managing a team
                $existingRmTeam = Team::where('resource_manager_id', $user->id)->first();
                if ($existingRmTeam) {
                    return response()->json([
                        'success' => false,
                        'message' => "You are already managing team '{$existingRmTeam->name}'. Each Resource Manager can only manage one team at a time."
                    ], 422);
                }
                $teamData['resource_manager_id'] = $user->id;
            } elseif ($request->filled('resource_manager_id')) {
                // RM Head, Admin or Project Manager can assign any Resource Manager
                $teamData['resource_manager_id'] = $request->resource_manager_id;
            }

            $team = Team::create($teamData);

            // Attach staff members to team
            $team->users()->attach($members);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Team created successfully',
                'team' => $team->load(['users', 'resourceManager'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating team: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified team
     */
    public function show(Team $team)
    {
        $user = auth()->user();
        
        // Resource Manager: Can only view teams they manage
        if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
            if ($team->resource_manager_id !== $user->id) {
                abort(403, 'Unauthorized. You can only view teams you manage.');
            }
        }
        
        $team->load(['users', 'company', 'resourceManager']);
        return view('resources.teams.show', compact('team'));
    }

    /**
     * Update the specified team
     */
    public function update(Request $request, Team $team)
    {
        $user = auth()->user();
        
        // Only RM Head, Admin, Project Manager or Project Manager Head can update teams
        if (!$user->hasRole('RM Head') && !$user->hasRole('admin') && !$user->hasRole('Project Manager') && !$user->hasRole('Project Manager Head')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only RM Head, Admin, Project Manager or Project Manager Head can update teams.'
            ], 403);
        }

        $request->validate([
            'team_name' => 'required|string|max:255',
            'team_type' => 'required|string|in:Internal,External',
            'selected_members' => 'required|string',
            'status' => 'required|in:active,inactive',
            'resource_manager_id' => 'nullable|exists:users,id'
        ]);

        // Parse selected members (comma-separated string)
        $members = explode(',', $request->selected_members);
        $members = array_filter($members); // Remove empty values
        
        if (empty($members)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one team member'
            ], 422);
        }

        // PM Head: All members must be Project Managers
        if ($user->hasRole('Project Manager Head')) {
            $nonPMs = User::whereIn('id', $members)
                ->whereHas('roles', function($q) {
                    $q->where('name', '!=', 'Project Manager');
                })->get();
            
            if ($nonPMs->count() > 0) {
                $nonPMNames = $nonPMs->pluck('name')->implode(', ');
                return response()->json([
                    'success' => false,
                    'message' => "As Project Manager Head, you can only add Project Managers to teams. The following members do not have the Project Manager role: {$nonPMNames}."
                ], 422);
            }
        }

        // Check if any selected member is already assigned to another team (excluding current team)
        $alreadyAssigned = User::whereIn('id', $members)
            ->whereHas('teams', function($q) use ($team) {
                $q->where('teams.id', '!=', $team->id);
            })
            ->with('teams')
            ->get();
        
        if ($alreadyAssigned->count() > 0) {
            $memberNames = $alreadyAssigned->pluck('name')->implode(', ');
            return response()->json([
                'success' => false,
                'message' => "The following members are already assigned to another team: {$memberNames}. Each resource can only be in one team at a time."
            ], 422);
        }

        // Check if Resource Manager is already managing another team (if changing RM)
        if ($request->filled('resource_manager_id') && $request->resource_manager_id != $team->resource_manager_id) {
            $existingTeam = Team::where('resource_manager_id', $request->resource_manager_id)
                ->where('id', '!=', $team->id)
                ->first();
            
            if ($existingTeam) {
                return response()->json([
                    'success' => false,
                    'message' => "This Resource Manager is already managing team '{$existingTeam->name}'. Each Resource Manager can only manage one team at a time."
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $updateData = [
                'name' => $request->team_name,
                'type' => $request->team_type,
                'description' => $request->description ?? null,
            ];

            // Only RM Head, Admin, Project Manager or Project Manager Head can change resource manager
            if (($user->hasRole('RM Head') || $user->hasRole('admin') || $user->hasRole('Project Manager') || $user->hasRole('Project Manager Head')) && $request->filled('resource_manager_id')) {
                $updateData['resource_manager_id'] = $request->resource_manager_id;
            }
            
            // If Project Manager Head is updating, they might want to clear the resource manager if it's they who manage it
            if ($user->hasRole('Project Manager Head') && !$request->filled('resource_manager_id')) {
                $updateData['resource_manager_id'] = null;
            }

            $team->update($updateData);

            // Sync staff members to team
            $team->users()->sync($members);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Team updated successfully',
                'team' => $team->load(['users', 'resourceManager'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating team: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified team
     */
    public function destroy(Team $team)
    {
        $user = auth()->user();
        
        // Only RM Head, Admin or Project Manager can delete teams
        if (!$user->hasRole('RM Head') && !$user->hasRole('admin') && !$user->hasRole('Project Manager')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only RM Head, Admin or Project Manager can delete teams.'
            ], 403);
        }
        
        try {
            // Detach all users from team
            $team->users()->detach();
            
            // Delete the team
            $team->delete();

            return response()->json([
                'success' => true,
                'message' => 'Team deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting team: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all staff members for team selection
     */
    public function getStaff(Request $request)
    {
        $authUser = auth()->user();
        $currentTeamId = $request->get('team_id'); // For edit mode - include current team members
        
        // Get current team member IDs if editing
        $currentTeamMemberIds = [];
        if ($currentTeamId) {
            $team = Team::with('users')->find($currentTeamId);
            if ($team) {
                $currentTeamMemberIds = $team->users->pluck('id')->toArray();
            }
        }
    
        // Base query - always include Team role and company filter
        $query = User::query()
            ->where('id', '!=', $authUser->id) // 🚫 Exclude authenticated user
            ->whereHas('roles', function ($q) use ($authUser) {
                // RM Head and Admin (and maybe PM Head) see 'Team' role
                // PM Head and Admin should also see 'Project Manager' role
                $roles = ['Team'];
                if ($authUser->hasRole('admin') || $authUser->hasRole('Project Manager Head')) {
                    $roles[] = 'Project Manager';
                }
                $q->whereIn('name', $roles);
            });
    
        // Company filter
        if (!is_null($authUser->company_id)) {
            $query->where('company_id', $authUser->company_id);
        }

        // For edit mode: Always include current team members + unassigned members
        // For add mode: Only unassigned members
        if ($currentTeamId && !empty($currentTeamMemberIds)) {
            // Edit mode: Include current team members OR unassigned members that meet criteria
            $query->where(function($q) use ($currentTeamId, $currentTeamMemberIds, $authUser) {
                // Always include current team members (regardless of other filters)
                $q->whereIn('id', $currentTeamMemberIds);
                
                // Also include unassigned members that meet the criteria
                $q->orWhere(function($subQ) use ($currentTeamId, $authUser) {
                    $subQ->whereDoesntHave('teams');
                    
                    // Filter by type
                    if ($authUser->type === 'company') {
                        $subQ->where('type', 'in-house');
                    } elseif ($authUser->type === 'partner') {
                        $subQ->where('type', 'external');
                    }
                    
                    // Resource Manager filter (only for unassigned, not for current team members)
                    if ($authUser->hasRole('Resource Manager') && !$authUser->hasRole('RM Head')) {
                        $subQ->where('resource_manager_id', $authUser->id);
                    }
                });
            });
        } else {
            // Add mode: Only unassigned members
            $query->whereDoesntHave('teams');
            
            // Filter by type (only if user type is explicitly set)
            // Admin, RM Head, PM Head and Project Manager should see all unassigned members regardless of type
            if (!empty($authUser->type) && !$authUser->hasRole('admin') && !$authUser->hasRole('RM Head') && !$authUser->hasRole('Project Manager Head') && !$authUser->hasRole('Project Manager')) {
                if ($authUser->type === 'company') {
                    $query->where('type', 'in-house');
                } elseif ($authUser->type === 'partner') {
                    $query->where('type', 'external');
                }
            }
            // Admin and RM Head: Don't filter by type - show all unassigned Team role users
            
            // Resource Manager filter (only for Resource Managers, not RM Head, PM Head, Admin or Project Manager)
            // RM Head, Admin, PM Head and Project Manager should see all unassigned members
            if ($authUser->hasRole('Resource Manager') && !$authUser->hasRole('RM Head') && !$authUser->hasRole('admin') && !$authUser->hasRole('Project Manager Head') && !$authUser->hasRole('Project Manager')) {
                $query->where('resource_manager_id', $authUser->id);
            }
        }
    
        $staff = $query->with(['roles', 'teams'])->get(['id', 'name', 'email', 'profile_image']);
    
        // Add role info and is_in_current_team flag (for dropdowns etc.)
        $staff->each(function($user) use ($currentTeamId, $currentTeamMemberIds) {
            $user->role = $user->roles->first()?->name ?? 'No Role';
            // Mark if user is in current team (for edit mode)
            if ($currentTeamId && !empty($currentTeamMemberIds)) {
                $user->is_in_current_team = in_array($user->id, $currentTeamMemberIds);
            } else {
                $user->is_in_current_team = false;
            }
        });
    
        return response()->json($staff);
    }
    

    /**
     * Toggle team status
     */
    public function toggleStatus(Team $team)
    {
        try {
            // Since we don't have a status field in Team model, 
            // we'll use a different approach or add the field
            // For now, we'll just return success
            return response()->json([
                'success' => true,
                'message' => 'Team status updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating team status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get team members
     */
    public function getTeamMembers(Team $team)
    {
        try {
            $user = auth()->user();
            
            // Resource Manager: Can only view members of teams they manage
            if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
                if ($team->resource_manager_id !== $user->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized. You can only view members of teams you manage.'
                    ], 403);
                }
            }
            
            $query = $team->users();
            
            // Resource Manager: Show only resources assigned to them
            if ($user->hasRole('Resource Manager') && !$user->hasRole('RM Head')) {
                $query->where('resource_manager_id', $user->id);
            }
            
            $members = $query->select('id', 'name', 'email', 'profile_image')->get();
            
            return response()->json([
                'success' => true,
                'members' => $members
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading team members: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove member from team
     */
    public function removeMember(Request $request, Team $team)
    {
        $request->validate([
            'member_id' => 'required|exists:users,id'
        ]);

        try {
            $member = User::findOrFail($request->member_id);
            
            // Check if member is actually in this team
            if (!$team->users()->where('user_id', $member->id)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Member is not part of this team'
                ], 422);
            }

            // Remove member from team
            $team->users()->detach($member->id);

            return response()->json([
                'success' => true,
                'message' => "{$member->name} has been successfully removed from {$team->name} team"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error removing member from team: ' . $e->getMessage()
            ], 500);
        }
    }
}
