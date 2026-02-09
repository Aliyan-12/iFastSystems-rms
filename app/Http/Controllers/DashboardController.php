<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\User;
use App\Models\Company;
use App\Models\ResourceAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Get basic project statistics for all users (for Project Overview and Performance Graphs)
        $totalProjects = 0;
        $activeProjects = 0;
        $completedProjects = 0;
        $performanceData = [];
        $totalBudget = 0;
        $totalResources = 0;
        
        // Super-admin: Get overall system statistics (clients, companies, etc.)
        $totalClients = 0;
        $activeClients = 0;
        $inactiveClients = 0;
        $totalCompanies = 0;
        $totalUsers = 0;
        
        // Initialize variables that might be used in final compact()
        $resources = collect([]);
        $startDate = Carbon::now()->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();
        $period = 'month';
        
        if ($user->hasRole('super-admin')) {
            // Get all clients statistics
            $allClients = User::where('type', 'company')->get();
            $totalClients = $allClients->count();
            $activeClients = $allClients->where('is_active', true)->count();
            $inactiveClients = $allClients->where('is_active', false)->count();
            
            // Get total companies
            $totalCompanies = Company::count();
            
            // Get total users (excluding super-admin)
            $totalUsers = User::whereDoesntHave('roles', function($q) {
                $q->where('name', 'super-admin');
            })->count();
            
            // Get all projects for super-admin overview
            $allProjects = Project::with(['resourceAllocations'])->get();
            $totalProjects = $allProjects->count();
            $activeProjects = $allProjects->where('status', 'in_progress')->count();
            $completedProjects = $allProjects->where('status', 'completed')->count();
            // Exclude planned projects from budget calculation
            $totalBudget = $allProjects->where('status', '!=', 'planned')->sum('selling_price');
            
            // Get all Team role users
            $resourceQuery = User::whereHas('roles', function ($q) {
                $q->where('name', 'Team');
            });
            $resources = $resourceQuery->with(['resourceAllocations.project'])->get();
            $totalResources = $resources->count();
            
            // Calculate performance metrics for all projects
            $performanceData = $allProjects->map(function($project) {
                $allocatedHours = $project->resourceAllocations->sum('allocated_hours');
                $totalCost = $project->resourceAllocations->sum('total_cost');
                
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' => $project->status,
                    'budget' => $project->selling_price, // Use selling_price for display
                    'total_cost' => $totalCost,
                    'allocated_hours' => $allocatedHours,
                    'start_date' => $project->start_date,
                    'end_date' => $project->end_date,
                ];
            });
        } elseif ($user->company_id) {
            // Check if user's company is a partner company
            $userCompany = Company::find($user->company_id);
            $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
            
            // Filter projects based on role
            $projectQuery = Project::query();
            
            // Resource Manager or Admin: Show all company projects (for regular companies)
            // For partner companies: Show projects where their resources are assigned
            if ($user->hasRole('Resource Manager') || $user->hasRole('admin')) {
                if ($isPartnerCompany || $user->type === 'partner') {
                    // Partner company: Get projects where their resources are assigned
                    $partnerCompanyUserIds = User::where('company_id', $user->company_id)->pluck('id')->toArray();
                    
                    // Also get users from teams belonging to this company
                    $teamUserIds = DB::table('team_user')
                        ->join('teams', 'team_user.team_id', '=', 'teams.id')
                        ->where('teams.company_id', $user->company_id)
                        ->pluck('team_user.user_id')
                        ->toArray();
                    
                    $partnerCompanyUserIds = array_unique(array_merge($partnerCompanyUserIds, $teamUserIds));
                    
                    if (!empty($partnerCompanyUserIds)) {
                        // Get project IDs from resource allocations
                        $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $partnerCompanyUserIds)
                            ->where('booking_type', 'hard')
                            ->pluck('project_id')
                            ->unique()
                            ->toArray();
                        
                        // Get project IDs from work_plan where partner resources are assigned
                        $allProjects = Project::whereNotNull('work_plan')->get();
                        $projectIdsFromWorkPlan = [];
                        
                        foreach ($allProjects as $project) {
                            $workPlan = $project->work_plan ?? [];
                            if (is_array($workPlan)) {
                                foreach ($workPlan as $task) {
                                    if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== null && in_array($task['assigned_user_id'], $partnerCompanyUserIds)) {
                                        $projectIdsFromWorkPlan[] = $project->id;
                                        break;
                                    }
                                }
                            }
                        }
                        
                        $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                        
                        if (!empty($allProjectIds)) {
                            $projectQuery->whereIn('id', $allProjectIds);
                        } else {
                            $projectQuery->where('id', 0); // No projects found
                        }
                    } else {
                        $projectQuery->where('id', 0); // No users found
                    }
                } else {
                    // Regular company: Show all company projects
                    // BUT if Resource Manager, only show projects where their confirmed team members are assigned
                    if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
                         // Get team members managed by this RM
                         $teamUserIds = DB::table('team_user')
                            ->join('teams', 'team_user.team_id', '=', 'teams.id')
                            ->where('teams.resource_manager_id', $user->id) 
                            ->pluck('team_user.user_id')
                            ->toArray();
                            
                         if (!empty($teamUserIds)) {
                            // Get project IDs from resource allocations
                            $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $teamUserIds)
                                ->where('booking_type', 'hard')
                                ->pluck('project_id')
                                ->unique()
                                ->toArray();
                            
                            // Get project IDs from work_plan where team members are assigned
                            $allCompanyProjects = Project::where('company_id', $user->company_id)
                                ->whereNotNull('work_plan')
                                ->get();
                            $projectIdsFromWorkPlan = [];
                            
                            foreach ($allCompanyProjects as $project) {
                                $workPlan = $project->work_plan ?? [];
                                if (is_array($workPlan)) {
                                    foreach ($workPlan as $task) {
                                        if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== null && in_array($task['assigned_user_id'], $teamUserIds)) {
                                            $projectIdsFromWorkPlan[] = $project->id;
                                            break;
                                        }
                                    }
                                }
                            }
                            
                            $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                            
                            if (!empty($allProjectIds)) {
                                $projectQuery->whereIn('id', $allProjectIds);
                            } else {
                                $projectQuery->where('id', 0); // No assigned projects
                            }
                         } else {
                             $projectQuery->where('id', 0); // No team members found
                         }
                    } else {
                        // Admin sees all
                        $projectQuery->where('company_id', $user->company_id);
                    }
                }
            }
            // Project Manager Head: Show all projects managed by Project Managers
            elseif ($user->hasRole('Project Manager Head')) {
                // Get all Project Manager IDs
                $projectManagerIds = User::role('Project Manager')
                    ->where('company_id', $user->company_id)
                    ->pluck('id')
                    ->toArray();
                
                if (!empty($projectManagerIds)) {
                    $projectQuery->whereIn('project_manager_id', $projectManagerIds);
                } else {
                    $projectQuery->where('id', 0); // No Project Managers found
                }
            }
            // Project Manager: Show only their own projects
            elseif ($user->hasRole('Project Manager')) {
                $projectQuery->where('project_manager_id', $user->id);
            }
            // Staff/Team: Show only projects where they are assigned to tasks
            elseif ($user->hasRole('staff') || $user->hasRole('Team')) {
                // Check if user belongs to a partner company
                $userCompany = Company::find($user->company_id);
                $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
                
                if ($isPartnerCompany || $user->type === 'partner') {
                    // Partner company Team: Get all projects where this user is assigned (regardless of project's company)
                    $allProjects = Project::whereNotNull('work_plan')->get();
                    $assignedProjectIds = [];
                    
                    foreach ($allProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (is_array($workPlan)) {
                            foreach ($workPlan as $task) {
                                $taskAssignedIds = [];
                                if (!empty($task['assigned_user_id'])) $taskAssignedIds[] = (int)$task['assigned_user_id'];
                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    foreach ($task['assigned_user_ids'] as $id) $taskAssignedIds[] = (int)$id;
                                }
                                
                                if (in_array((int)$user->id, array_unique($taskAssignedIds))) {
                                    $assignedProjectIds[] = $project->id;
                                    break; // Found assignment, move to next project
                                }
                            }
                        }
                        
                        // Also check resource allocations
                        if ($project->resourceAllocations()->where('user_id', $user->id)->exists()) {
                            if (!in_array($project->id, $assignedProjectIds)) {
                                $assignedProjectIds[] = $project->id;
                            }
                        }
                    }
                    
                    if (!empty($assignedProjectIds)) {
                        $projectQuery->whereIn('id', $assignedProjectIds);
                    } else {
                        // No assigned projects, return empty result
                        $projectQuery->where('id', 0);
                    }
                } else {
                    // Regular company Team: Get project IDs where user is assigned to tasks (only from their company)
                    $allCompanyProjects = Project::where('company_id', $user->company_id)
                        ->whereNotNull('work_plan')
                        ->get();
                    
                    $assignedProjectIds = [];
                    foreach ($allCompanyProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (is_array($workPlan)) {
                            foreach ($workPlan as $task) {
                                $taskAssignedIds = [];
                                if (!empty($task['assigned_user_id'])) $taskAssignedIds[] = (int)$task['assigned_user_id'];
                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    foreach ($task['assigned_user_ids'] as $id) $taskAssignedIds[] = (int)$id;
                                }
                                
                                if (in_array((int)$user->id, array_unique($taskAssignedIds))) {
                                    $assignedProjectIds[] = $project->id;
                                    break; // Found assignment, move to next project
                                }
                            }
                        }
                    }
                    
                    if (!empty($assignedProjectIds)) {
                        $projectQuery->whereIn('id', $assignedProjectIds);
                    } else {
                        // No assigned projects, return empty result
                        $projectQuery->where('id', 0);
                    }
                }
            }
            
            $projects = $projectQuery->with(['resourceAllocations.user', 'projectManager'])->get();
            $totalProjects = $projects->count();
            $activeProjects = $projects->where('status', 'in_progress')->count();
            $completedProjects = $projects->where('status', 'completed')->count();
            // Exclude planned projects from budget calculation
            $totalBudget = $projects->where('status', '!=', 'planned')->sum('selling_price');
            
            // Get Total Resources count based on role
            $totalResources = User::where('company_id', $user->company_id);
                
            if ($user->hasRole('Project Manager Head')) {
                 // PM Head counts Project Managers
                 $totalResources->whereHas('roles', function ($q) {
                    $q->where('name', 'Project Manager');
                 });
            } else {
                 // Others count 'Team' role
                 $totalResources->whereHas('roles', function ($q) {
                    $q->where('name', 'Team');
                 });
            }
                
            // If Resource Manager (and not admin), only count their team members
            if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
                // Get team members managed by this RM
                 $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.resource_manager_id', $user->id) 
                    ->pluck('team_user.user_id')
                    ->toArray();
                    
                if (!empty($teamUserIds)) {
                    $totalResources->whereIn('id', $teamUserIds);
                } else {
                    $totalResources->where('id', 0);
                }
            }
            
            $totalResources = $totalResources->count();
            
            // Calculate Project/Team metrics for dashboard overview
            $assignedResourcesCount = 0;
            $projectProgress = [];
            $averageProgress = 0;
            
            // Calculate metrics if any projects exist for this user/company
            if ($projects->count() > 0) {
                // Get unique assigned resources across all PM's projects
                $assignedResourceIds = [];
                foreach ($projects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan)) {
                        foreach ($workPlan as $task) {
                            if (!empty($task['assigned_user_id'])) {
                                $assignedResourceIds[] = (int)$task['assigned_user_id'];
                            }
                            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                foreach ($task['assigned_user_ids'] as $id) {
                                    $assignedResourceIds[] = (int)$id;
                                }
                            }
                        }
                    }
                    // Also get from resource allocations
                    foreach ($project->resourceAllocations as $allocation) {
                        if ($allocation->user_id) {
                            $assignedResourceIds[] = $allocation->user_id;
                        }
                    }
                }
                $assignedResourceIds = array_unique($assignedResourceIds);
                $assignedResourcesCount = count($assignedResourceIds);
                
                // Calculate project progress and delayed tasks
                $totalDelayedTasks = 0;
                $today = Carbon::today();
                
                // First, calculate total delayed tasks across all projects
                foreach ($projects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan) && !empty($workPlan)) {
                        foreach ($workPlan as $task) {
                            $taskStatus = $task['status'] ?? 'todo';
                            if ($taskStatus !== 'completed') {
                                // Check if task is delayed (end_date is before today, not equal to today)
                                $taskEndDate = $task['end_date'] ?? null;
                                if ($taskEndDate) {
                                    try {
                                        $endDate = Carbon::parse($taskEndDate)->startOfDay();
                                        $today = Carbon::today();
                                        // Only consider delayed if end_date is before today (not equal to today)
                                        if ($endDate->lt($today)) {
                                            $totalDelayedTasks++;
                                        }
                                    } catch (\Exception $e) {
                                        // Invalid date, skip
                                    }
                                }
                            }
                        }
                    }
                }
                
                // Sort projects by created_at (most recent first) and take only first 4 for display
                $sortedProjects = $projects->sortByDesc('created_at')->take(4);
                
                // Calculate progress for the 4 most recent projects (for display)
                foreach ($sortedProjects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    $totalTasks = 0;
                    $completedTasks = 0;
                    $delayedTasks = 0;
                    
                    if (is_array($workPlan) && !empty($workPlan)) {
                        foreach ($workPlan as $task) {
                            $totalTasks++;
                            $taskStatus = $task['status'] ?? 'todo';
                            
                            if ($taskStatus === 'completed') {
                                $completedTasks++;
                            } else {
                                // Check if task is delayed for this specific project (end_date is before today, not equal to today)
                                $taskEndDate = $task['end_date'] ?? null;
                                if ($taskEndDate) {
                                    try {
                                        $endDate = Carbon::parse($taskEndDate)->startOfDay();
                                        $today = Carbon::today();
                                        // Only consider delayed if end_date is before today (not equal to today)
                                        if ($endDate->lt($today)) {
                                            $delayedTasks++;
                                        }
                                    } catch (\Exception $e) {
                                        // Invalid date, skip
                                    }
                                }
                            }
                        }
                    }
                    
                    $progressPercentage = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 2) : 0;
                    
                    $projectProgress[] = [
                        'id' => $project->id,
                        'name' => $project->name,
                        'status' => $project->status,
                        'total_tasks' => $totalTasks,
                        'completed_tasks' => $completedTasks,
                        'delayed_tasks' => $delayedTasks,
                        'progress_percentage' => $progressPercentage,
                        'start_date' => $project->start_date,
                        'end_date' => $project->end_date,
                    ];
                }
                
                // Calculate average progress (for all projects, not just the 4 displayed)
                $allProjectsProgress = [];
                foreach ($projects as $project) {
                    // If project is completed, count it as 100% progress
                    if ($project->status === 'completed') {
                        $allProjectsProgress[] = 100;
                        continue;
                    }
                    
                    $workPlan = $project->work_plan ?? [];
                    $totalTasks = 0;
                    $completedTasks = 0;
                    
                    if (is_array($workPlan) && !empty($workPlan)) {
                        foreach ($workPlan as $task) {
                            $totalTasks++;
                            $taskStatus = $task['status'] ?? 'todo';
                            if ($taskStatus === 'completed') {
                                $completedTasks++;
                            }
                        }
                    }
                    
                    // If no tasks but project exists, consider it as 0% (not completed)
                    // Otherwise calculate based on completed tasks
                    $progressPercentage = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 2) : 0;
                    $allProjectsProgress[] = $progressPercentage;
                }
                
            }
            
            if ($user->hasRole('Project Manager')) {
                // Keep specific initialization for PMs if needed, though most metrics are now general
            } else {
                // Initialize for non-PM users
                $totalDelayedTasks = $totalDelayedTasks ?? 0;
            }
            
            // Calculate performance metrics for all users (for Project Performance Graphs)
            $performanceData = $projects->map(function($project) {
                $allocatedHours = $project->resourceAllocations->sum('allocated_hours');
                $totalCost = $project->resourceAllocations->sum('total_cost');
                
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' => $project->status,
                    'budget' => $project->selling_price, // Use selling_price for display
                    'total_cost' => $totalCost,
                    'allocated_hours' => $allocatedHours,
                    'start_date' => $project->start_date,
                    'end_date' => $project->end_date,
                ];
            });
        }
        
        // Team/Staff: Get assigned tasks statistics
        $totalAssignedTasks = 0;
        $pendingTasks = 0;
        $ongoingTasks = 0;
        $completedTasks = 0;
        $totalDelayedTasks = 0;
        
        // Team/staff: check role by name (case-insensitive) so "team"/"Team" both match
        $isTeamOrStaffRole = $user->hasRole('Team') || $user->hasRole('staff')
            || $user->roles->contains(fn ($r) => in_array(strtolower($r->name ?? ''), ['team', 'staff']));

        if ($isTeamOrStaffRole) {
            // Partner detection: same as ProjectController (user type, or any user in company type=partner, or company is partner by parent_company_id)
            $isPartnerCompany = false;
            if ($user->company_id) {
                $isPartnerCompany = User::where('company_id', $user->company_id)
                    ->where('type', 'partner')
                    ->exists();
                if (!$isPartnerCompany) {
                    $userCompany = Company::find($user->company_id);
                    $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
                }
            }
            $isPartnerUser = $isPartnerCompany || $user->type === 'partner';

            // For partner: get company user IDs (same as ProjectController) so we count company-wide tasks to match task list
            $companyUserIdsInt = [];
            if ($isPartnerUser && $user->company_id) {
                $companyUserIdsInt = User::where('company_id', $user->company_id)->pluck('id')->map(fn ($id) => (int) $id)->toArray();
                $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.company_id', $user->company_id)
                    ->pluck('team_user.user_id')
                    ->map(fn ($id) => (int) $id)
                    ->toArray();
                $companyUserIdsInt = array_unique(array_merge($companyUserIdsInt, $teamUserIds));
            }

            // Get all projects where user might be assigned (same scope as My Tasks page so counts match)
            if ($isPartnerUser) {
                // Partner: planned/in_progress/completed so counts align with task list
                $allProjects = Project::whereNotNull('work_plan')
                    ->whereIn('status', ['planned', 'in_progress', 'completed'])
                    ->get();
            } else {
                // Regular company Team: exact same scope as My Tasks – all projects with work_plan (no company/status filter)
                $allProjects = Project::whereNotNull('work_plan')->get();
            }

            // Count tasks: for partner count tasks assigned to any company user (match task list); else current user only
            $countTaskForUser = $isPartnerUser && !empty($companyUserIdsInt)
                ? fn ($assignedUserIds) => !empty(array_intersect($assignedUserIds, $companyUserIdsInt))
                : fn ($assignedUserIds) => in_array((int) $user->id, $assignedUserIds);

            foreach ($allProjects as $project) {
                $workPlan = $project->work_plan ?? [];
                if (!is_array($workPlan)) {
                    continue;
                }
                foreach ($workPlan as $task) {
                    if (!is_array($task)) {
                        continue;
                    }
                    $assignedUserIds = [];
                    if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== '' && $task['assigned_user_id'] !== null) {
                        $assignedUserIds[] = (int) $task['assigned_user_id'];
                    }
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        foreach ($task['assigned_user_ids'] as $id) {
                            if ($id !== '' && $id !== null) {
                                $assignedUserIds[] = (int) $id;
                            }
                        }
                    }
                    $assignedUserIds = array_unique(array_filter($assignedUserIds));

                    if ($countTaskForUser($assignedUserIds)) {
                            $totalAssignedTasks++;
                            $taskStatus = $task['status'] ?? 'todo';
                            
                            if ($taskStatus === 'completed') {
                                $completedTasks++;
                            } elseif ($taskStatus === 'in_progress' || $taskStatus === 'in-progress') {
                                $ongoingTasks++;
                            } else {
                                $pendingTasks++;
                            }
                            
                            // Check for delayed tasks: Overdue and not completed
                            if ($taskStatus !== 'completed') {
                                $taskEndDate = $task['end_date'] ?? null;
                                if ($taskEndDate) {
                                    try {
                                        $endDate = \Carbon\Carbon::parse($taskEndDate)->startOfDay();
                                        if ($endDate->lt(\Carbon\Carbon::today())) {
                                            $totalDelayedTasks++;
                                        }
                                    } catch (\Exception $e) {
                                        // Ignore parsing errors
                                    }
                                }
                            }
                    }
                }
            }
        }

        // Only show advanced analytics for Resource Manager, Project Manager Head, and Admin
        if ($user->hasRole('Resource Manager') || $user->hasRole('Project Manager Head') || $user->hasRole('admin')) {
            if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
                // Get team members managed by this RM
                 $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.resource_manager_id', $user->id) 
                    ->pluck('team_user.user_id')
                    ->toArray();

                // Get projects where team members are assigned (Allocation or Work Plan)
                $projectIds = [];
                if (!empty($teamUserIds)) {
                    $projectIds = ResourceAllocation::whereIn('user_id', $teamUserIds)->pluck('project_id')->unique()->toArray();
                    
                    // Work Plan assignments
                    $allCompanyProjects = Project::where('company_id', $user->company_id)->whereNotNull('work_plan')->get();
                    foreach ($allCompanyProjects as $p) {
                        $wp = $p->work_plan ?? [];
                        foreach ($wp as $t) {
                            if (isset($t['assigned_user_id']) && in_array($t['assigned_user_id'], $teamUserIds)) {
                                $projectIds[] = $p->id;
                                break;
                            }
                        }
                    }
                    $projectIds = array_unique($projectIds);
                }

                if (!empty($projectIds)) {
                    $projects = Project::whereIn('id', $projectIds)
                        ->with(['projectManager', 'resourceAllocations.user'])
                        ->get();
                } else {
                    $projects = collect([]);
                }
            }

            // Statistics based on filtered projects
            $totalProjects = $projects->count();
            $activeProjects = $projects->where('status', 'in_progress')->count();
            $completedProjects = $projects->where('status', 'completed')->count();
            $totalBudget = $projects->where('status', '!=', 'planned')->sum('selling_price');
            
            // Get relevant resources based on role
            $resourceQuery = User::where('company_id', $user->company_id);
            
            if ($user->hasRole('Project Manager Head')) {
                // PM Head manages Project Managers
                $resourceQuery->whereHas('roles', function ($q) {
                    $q->where('name', 'Project Manager');
                });
            } else {
                // Others manage Team members
                $resourceQuery->whereHas('roles', function ($q) {
                    $q->where('name', 'Team');
                });
            }
            
            if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
                if (!empty($teamUserIds)) {
                    $resourceQuery->whereIn('id', $teamUserIds);
                } else {
                    $resourceQuery->where('id', 0);
                }
            }
            $resources = $resourceQuery->with(['resourceAllocations.project'])->get();
            $totalResources = $resources->count();
            
            // Heatmap: current month, date-wise (day columns)
            $period = 'day';
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            
            // Re-fetch resources with allocation filters for the dashboard range
            $resourceQuery = User::role('Team')
                ->where('company_id', $user->company_id);
            
            if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
                if (!empty($teamUserIds)) {
                    $resourceQuery->whereIn('id', $teamUserIds);
                } else {
                    $resourceQuery->where('id', 0);
                }
            }

            $resources = $resourceQuery->with(['resourceAllocations' => function($query) use ($startDate, $endDate) {
                    $query->where(function($q) use ($startDate, $endDate) {
                        $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                          ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                          ->orWhere(function($sub) use ($startDate, $endDate) {
                              $sub->where('start_date', '<=', $startDate->format('Y-m-d'))
                                  ->where('end_date', '>=', $endDate->format('Y-m-d'));
                          });
                    });
                }, 'resourceAllocations.project'])
                ->get();
            
            // Utilization Matrix
            $startOfMonth = Carbon::now()->startOfMonth();
            $endOfMonth = Carbon::now()->endOfMonth();
            
            $utilizationData = [];
            foreach ($resources as $resource) {
                $allocationQuery = ResourceAllocation::where('user_id', $resource->id)
                    ->whereBetween('start_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')]);
                
                if (!empty($projectIds)) {
                    $allocationQuery->whereIn('project_id', $projectIds);
                } else {
                    $allocationQuery->where('project_id', 0);
                }
                
                $allocations = $allocationQuery->get();
                $totalAllocatedHours = $allocations->sum('allocated_hours');
                
                $workingDays = 0;
                $cursor = $startOfMonth->copy();
                while ($cursor->lte($endOfMonth)) {
                    if (!in_array($cursor->dayOfWeekIso, [6, 7])) {
                        $workingDays++;
                    }
                    $cursor->addDay();
                }
                $totalAvailableHours = $workingDays * 8;
                $utilizationPercentage = $totalAvailableHours > 0 ? ($totalAllocatedHours / $totalAvailableHours) * 100 : 0;
                
                $utilizationData[] = [
                    'resource' => $resource,
                    'allocated_hours' => $totalAllocatedHours,
                    'available_hours' => $totalAvailableHours,
                    'utilization_percentage' => round($utilizationPercentage, 2),
                    'allocations' => $allocations,
                ];
            }
            
            return view('dashboard/index', compact(
                'totalProjects',
                'activeProjects',
                'completedProjects',
                'totalBudget',
                'totalResources',
                'projects',
                'resources',
                'startDate',
                'endDate',
                'performanceData',
                'utilizationData',
                'startOfMonth',
                'endOfMonth',
                'totalClients',
                'activeClients',
                'inactiveClients',
                'totalCompanies',
                'totalUsers',
                'totalAssignedTasks',
                'pendingTasks',
                'ongoingTasks',
                'completedTasks'
            ));
        }
        
        // Project Manager specific data
        $assignedResourcesCount = $assignedResourcesCount ?? 0;
        $projectProgress = $projectProgress ?? [];
        $averageProgress = $averageProgress ?? 0;
        
        // Initialize Project Manager specific variables if not set
        $assignedResourcesCount = $assignedResourcesCount ?? 0;
        $projectProgress = $projectProgress ?? [];
        $averageProgress = $averageProgress ?? 0;
        $totalDelayedTasks = $totalDelayedTasks ?? 0;
        
        return view('dashboard/index', compact(
            'totalProjects',
            'activeProjects',
            'completedProjects',
            'performanceData',
            'totalBudget',
            'assignedResourcesCount',
            'projectProgress',
            'averageProgress',
            'totalDelayedTasks',
            'totalResources',
            'totalClients',
            'activeClients',
            'inactiveClients',
            'totalCompanies',
            'totalUsers',
            'totalAssignedTasks',
            'pendingTasks',
            'ongoingTasks',
            'completedTasks',
            'resources',
            'startDate',
            'endDate',
            'period'
        ));
    }
    
    // Executive Reports
    public function executiveReports()
    {
        $user = Auth::user();
        
        // Get company projects
        $projectQuery = Project::where('company_id', $user->company_id);

        // Strict Filtering for Resource Manager
        if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
             $teamUserIds = DB::table('team_user')
                ->join('teams', 'team_user.team_id', '=', 'teams.id')
                ->where('teams.resource_manager_id', $user->id)
                ->pluck('team_user.user_id')
                ->toArray();
                
             if (!empty($teamUserIds)) {
                $projectIds = ResourceAllocation::whereIn('user_id', $teamUserIds)->pluck('project_id')->unique()->toArray();
                // Also check work plan assignments
                $allProjects = Project::where('company_id', $user->company_id)->whereNotNull('work_plan')->get();
                $wpProjectIds = [];
                foreach ($allProjects as $p) {
                    $wp = $p->work_plan ?? [];
                    foreach ($wp as $t) {
                        if (isset($t['assigned_user_id']) && in_array($t['assigned_user_id'], $teamUserIds)) {
                            $wpProjectIds[] = $p->id;
                            break;
                        }
                    }
                }
                $finalProjectIds = array_unique(array_merge($projectIds, $wpProjectIds));
                $projectQuery->whereIn('id', $finalProjectIds);
             } else {
                 $projectQuery->where('id', 0);
             }
        }

        $projects = $projectQuery->with(['projectManager', 'resourceAllocations.user'])
            ->get();
        
        // Calculate statistics
        $totalProjects = $projects->count();
        $activeProjects = $projects->where('status', 'in_progress')->count();
        $completedProjects = $projects->where('status', 'completed')->count();
        // Exclude planned projects from budget calculation
        $totalBudget = $projects->where('status', '!=', 'planned')->sum('selling_price');
        
        $resourceQuery = User::where('company_id', $user->company_id);
        
        if ($user->hasRole('Project Manager Head')) {
            $resourceQuery->whereHas('roles', function($q) { $q->where('name', 'Project Manager'); });
        } else {
            $resourceQuery->whereHas('roles', function($q) { $q->where('name', 'Team'); });
        }

        if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
             if (!empty($teamUserIds)) {
                 $resourceQuery->whereIn('id', $teamUserIds);
             } else {
                 $resourceQuery->where('id', 0);
             }
        }
        $totalResources = $resourceQuery->count();
        
        return view('analytics.executive-reports', compact(
            'totalProjects',
            'activeProjects',
            'completedProjects',
            'totalBudget',
            'totalResources',
            'projects'
        ));
    }
    
    // Resource Heatmap
    public function resourceHeatmap(Request $request)
    {
        $user = Auth::user();
        
        // Get all resources with their allocations
        $resourceQuery = User::where('company_id', $user->company_id);
        
        if ($user->hasRole('Project Manager Head')) {
            $resourceQuery->whereHas('roles', function($q) {
                $q->where('name', 'Project Manager');
            });
        } else {
            $resourceQuery->whereHas('roles', function($q) {
                $q->where('name', 'Team');
            });
        }

        // Strict Filtering for Resource Manager: Only show their team
        if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
            $teamUserIds = DB::table('team_user')
                ->join('teams', 'team_user.team_id', '=', 'teams.id')
                ->where('teams.resource_manager_id', $user->id)
                ->pluck('team_user.user_id')
                ->toArray();
            
            if (!empty($teamUserIds)) {
                $resourceQuery->whereIn('id', $teamUserIds);
            } else {
                $resourceQuery->where('id', 0); // No members
            }
        }

        $resources = $resourceQuery->with(['resourceAllocations.project'])
            ->get();
        
        // Get date range: view_mode (month = date-wise, year = month-wise) or legacy start_date/end_date
        $viewMode = $request->input('view_mode');
        $period = 'day';

        if ($viewMode === 'year') {
            $year = (int) $request->input('year', now()->year);
            $startDate = Carbon::create($year, 1, 1)->startOfDay();
            $endDate = Carbon::create($year, 12, 31)->endOfDay();
            $period = 'day'; // heatmap columns = date-wise for full year
        } elseif ($viewMode === 'month' || $request->has('month') || $request->has('year')) {
            $month = (int) $request->input('month', now()->month);
            $year = (int) $request->input('year', now()->year);
            $startDate = Carbon::create($year, $month, 1)->startOfDay();
            $endDate = $startDate->copy()->endOfMonth();
            $period = 'day'; // heatmap columns = dates
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->input('start_date'));
            $endDate = Carbon::parse($request->input('end_date'));
            $period = $request->input('period', 'day');
        } else {
            // Default: current month, date-wise
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            $period = 'day';
        }
        
        if ($request->ajax()) {
            if ($request->has('dashboard')) {
                return view('dashboard.partials.heatmap-table', compact('resources', 'startDate', 'endDate', 'period'))->render();
            }
            return view('analytics.resource-heatmap', compact('resources', 'startDate', 'endDate', 'period'))->render();
        }

        return view('analytics.resource-heatmap', compact('resources', 'startDate', 'endDate', 'period'));
    }
    
    // Project Performance Graphs
    public function projectPerformance()
    {
        $user = Auth::user();
        
        // Get projects with performance data
        $projectQuery = Project::where('company_id', $user->company_id);

        // Strict Filtering for Resource Manager
        if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
             $teamUserIds = DB::table('team_user')
                ->join('teams', 'team_user.team_id', '=', 'teams.id')
                ->where('teams.resource_manager_id', $user->id)
                ->pluck('team_user.user_id')
                ->toArray();
                
             if (!empty($teamUserIds)) {
                $projectIds = ResourceAllocation::whereIn('user_id', $teamUserIds)->pluck('project_id')->unique()->toArray();
                // Also check work plan assignments
                $allProjects = Project::where('company_id', $user->company_id)->whereNotNull('work_plan')->get();
                $wpProjectIds = [];
                foreach ($allProjects as $p) {
                    $wp = $p->work_plan ?? [];
                    foreach ($wp as $t) {
                        if (isset($t['assigned_user_id']) && in_array($t['assigned_user_id'], $teamUserIds)) {
                            $wpProjectIds[] = $p->id;
                            break;
                        }
                    }
                }
                $finalProjectIds = array_unique(array_merge($projectIds, $wpProjectIds));
                $projectQuery->whereIn('id', $finalProjectIds);
             } else {
                 $projectQuery->where('id', 0);
             }
        }

        $projects = $projectQuery->with(['resourceAllocations'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Calculate performance metrics
        $performanceData = $projects->map(function($project) {
            $allocatedHours = $project->resourceAllocations->sum('allocated_hours');
            $totalCost = $project->resourceAllocations->sum('total_cost');
            
            return [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'budget' => $project->selling_price, // Use selling_price for display
                'total_cost' => $totalCost,
                'allocated_hours' => $allocatedHours,
                'start_date' => $project->start_date,
                'end_date' => $project->end_date,
            ];
        });
        
        return view('analytics.project-performance', compact('projects', 'performanceData'));
    }
    
    // Utilization Matrix
    public function utilizationMatrix()
    {
        $user = Auth::user();
        
        // Get resources
        $resourceQuery = User::where('company_id', $user->company_id)->whereHas('roles', function($q){ $q->where('name', 'Team'); });

        // Strict Filtering for Resource Manager
        if ($user->hasRole('Resource Manager') && !$user->hasRole('admin')) {
             $teamUserIds = DB::table('team_user')
                ->join('teams', 'team_user.team_id', '=', 'teams.id')
                ->where('teams.resource_manager_id', $user->id)
                ->pluck('team_user.user_id')
                ->toArray();
                
             if (!empty($teamUserIds)) {
                 $resourceQuery->whereIn('id', $teamUserIds);
             } else {
                 $resourceQuery->where('id', 0);
             }
        }

        $resources = $resourceQuery->get();
        
        // Get current month allocations
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        
        $utilizationData = [];
        foreach ($resources as $resource) {
            $allocations = ResourceAllocation::where('user_id', $resource->id)
                ->whereHas('project', function($query) use ($user) {
                    $query->where('company_id', $user->company_id);
                })
                ->whereBetween('start_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get();
            
            $totalAllocatedHours = $allocations->sum('allocated_hours');
            // Calculate working days excluding Saturdays and Sundays
            $workingDays = 0;
            $cursor = $startOfMonth->copy();
            while ($cursor->lte($endOfMonth)) {
                if (!in_array($cursor->dayOfWeekIso, [6, 7])) {
                    $workingDays++;
                }
                $cursor->addDay();
            }
            $totalAvailableHours = $workingDays * 8; // 8 hours per working day
            $utilizationPercentage = $totalAvailableHours > 0 ? ($totalAllocatedHours / $totalAvailableHours) * 100 : 0;
            
            $utilizationData[] = [
                'resource' => $resource,
                'allocated_hours' => $totalAllocatedHours,
                'available_hours' => $totalAvailableHours,
                'utilization_percentage' => round($utilizationPercentage, 2),
                'allocations' => $allocations,
            ];
        }
        
        return view('analytics.utilization-matrix', compact('utilizationData', 'startOfMonth', 'endOfMonth'));
    }

    /**
     * API: Get detailed projects data
     */
    public function getProjectsDetails(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type', 'all'); // all, active, completed
        
        $query = Project::query();
        
        if ($user->hasRole('super-admin')) {
            // Super admin sees all projects
        } elseif ($user->company_id) {
            // Check if user's company is a partner company
            $userCompany = Company::find($user->company_id);
            $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
            
            if ($isPartnerCompany || $user->type === 'partner') {
                // Partner company: Get projects where their resources are assigned
                $partnerCompanyUserIds = User::where('company_id', $user->company_id)->pluck('id')->toArray();
                
                // Also get users from teams belonging to this company
                $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.company_id', $user->company_id)
                    ->pluck('team_user.user_id')
                    ->toArray();
                
                $partnerCompanyUserIds = array_unique(array_merge($partnerCompanyUserIds, $teamUserIds));
                
                if (!empty($partnerCompanyUserIds)) {
                    // Get project IDs from resource allocations
                    $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $partnerCompanyUserIds)
                        ->where('booking_type', 'hard')
                        ->pluck('project_id')
                        ->unique()
                        ->toArray();
                    
                    // Get project IDs from work_plan where partner resources are assigned
                    $allProjects = Project::whereNotNull('work_plan')->get();
                    $projectIdsFromWorkPlan = [];
                    
                    foreach ($allProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (is_array($workPlan)) {
                            foreach ($workPlan as $task) {
                                $taskAssignedIds = [];
                                if (!empty($task['assigned_user_id'])) $taskAssignedIds[] = (int)$task['assigned_user_id'];
                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    foreach ($task['assigned_user_ids'] as $id) $taskAssignedIds[] = (int)$id;
                                }
                                
                                $matchesPartner = false;
                                foreach ($taskAssignedIds as $id) {
                                    if (in_array($id, $partnerCompanyUserIds)) {
                                        $matchesPartner = true;
                                        break;
                                    }
                                }
                                
                                if ($matchesPartner) {
                                    $projectIdsFromWorkPlan[] = $project->id;
                                    break;
                                }
                            }
                        }
                    }
                    
                    $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                    
                    if (!empty($allProjectIds)) {
                        $query->whereIn('id', $allProjectIds);
                    } else {
                        $query->where('id', 0); // No projects found
                    }
                } else {
                    $query->where('id', 0); // No users found
                }
            } else {
                // Regular company
                $query->where('company_id', $user->company_id);
            }
            
            if ($user->hasRole('Project Manager')) {
                $query->where('project_manager_id', $user->id);
            }
        } else {
            return response()->json(['data' => []]);
        }
        
        if ($type === 'active') {
            $query->where('status', 'in_progress');
        } elseif ($type === 'completed') {
            $query->where('status', 'completed');
        }
        
        $projects = $query->with(['projectManager', 'company'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return response()->json($projects);
    }

    /**
     * API: Get detailed clients data
     */
    public function getClientsDetails(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->hasRole('super-admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $type = $request->get('type', 'all'); // all, active, inactive
        
        $query = User::role('client');
        
        if ($type === 'active') {
            $query->where('is_active', true);
        } elseif ($type === 'inactive') {
            $query->where('is_active', false);
        }
        
        $clients = $query->with(['company'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return response()->json($clients);
    }

    /**
     * API: Get detailed users data
     */
    public function getUsersDetails(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->hasRole('super-admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $users = User::whereDoesntHave('roles', function($q) {
                $q->where('name', 'super-admin');
            })
            ->with(['company', 'roles'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return response()->json($users);
    }

    /**
     * API: Get detailed resources data
     */
    public function getResourcesDetails(Request $request)
    {
        $user = Auth::user();
        $pmAssigned = $request->get('pm_assigned', false);
        
        $query = User::whereHas('roles', function ($q) {
            $q->where('name', 'Team');
        });
        
        if ($user->hasRole('super-admin')) {
            // Show all resources
        } elseif ($user->company_id) {
            $query->where('company_id', $user->company_id);
            
            // If Project Manager wants only assigned resources
            if ($pmAssigned && $user->hasRole('Project Manager')) {
                $projectIds = Project::where('project_manager_id', $user->id)
                    ->where('company_id', $user->company_id)
                    ->pluck('id');

                // Get resources from allocations
                $resourceIdsFromAllocations = ResourceAllocation::whereIn('project_id', $projectIds)
                    ->pluck('user_id')
                    ->filter()
                    ->unique()
                    ->toArray();
                
                // Get resources from work_plan (PM's projects)
                $resourceIdsFromWorkPlan = [];
                $pmProjects = Project::whereIn('id', $projectIds)->get();
                foreach ($pmProjects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan)) {
                        foreach ($workPlan as $task) {
                            if (!empty($task['assigned_user_id'])) {
                                $resourceIdsFromWorkPlan[] = (int)$task['assigned_user_id'];
                            }
                            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                foreach ($task['assigned_user_ids'] as $id) {
                                    $resourceIdsFromWorkPlan[] = (int)$id;
                                }
                            }
                        }
                    }
                }
                
                $allAssignedResourceIds = array_unique(array_merge($resourceIdsFromAllocations, $resourceIdsFromWorkPlan));
                
                if (!empty($allAssignedResourceIds)) {
                    $query->whereIn('id', $allAssignedResourceIds);
                } else {
                    $query->where('id', 0); // No resources assigned
                }
            }
        } else {
            return response()->json(['data' => []]);
        }
        
        $resources = $query->with(['company', 'resourceAllocations.project'])
            ->orderBy('name')
            ->paginate(10);
        
        return response()->json($resources);
    }

    /**
     * API: Get detailed tasks data
     */
    public function getTasksDetails(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type', 'all'); // all, pending, ongoing, completed, delayed
        
        $isProjectManager = $user->hasRole('Project Manager');
        $isTeamOrStaff = $user->hasRole('Team') || $user->hasRole('staff');
        $isResourceManager = $user->hasRole('Resource Manager');
        $isAdmin = $user->hasRole('admin');
        $isSuperAdmin = $user->hasRole('super-admin');
        
        if (!$isTeamOrStaff && !$isProjectManager && !$isResourceManager && !$isAdmin && !$isSuperAdmin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        // Check if user belongs to a partner company
        $userCompany = $user->company_id ? Company::find($user->company_id) : null;
        $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
        
        if ($isSuperAdmin) {
            // Super Admin: All tasks in all projects
            $allProjects = Project::whereNotNull('work_plan')
                ->whereIn('status', ['in_progress', 'completed', 'planned'])
                ->get();
        } elseif ($isTeamOrStaff && ($isPartnerCompany || $user->type === 'partner')) {
            // Partner company Team: Get all projects where this user is assigned (regardless of project's company)
            $allProjects = Project::whereNotNull('work_plan')
                ->whereIn('status', ['in_progress', 'completed', 'planned'])
                ->get();
        } else {
            // Regular logic for other roles
            $allProjects = Project::where(function($query) use ($user, $isProjectManager, $isResourceManager, $isAdmin) {
                if ($user->company_id) {
                    $query->where('company_id', $user->company_id);
                }
                
                if ($isProjectManager && !$isAdmin && !$isResourceManager) {
                    $query->where('project_manager_id', $user->id);
                }
            })
            ->whereIn('status', ['in_progress', 'completed', 'planned'])
            ->get();
        }
        
        $tasks = [];
        foreach ($allProjects as $project) {
            $workPlan = $project->work_plan ?? [];
            if (is_array($workPlan)) {
                foreach ($workPlan as $index => $task) {
                    $assignedUserId = $task['assigned_user_id'] ?? null;
                    $taskEndDate = $task['end_date'] ?? null;
                    $isDelayed = false;
                    
                    // Check if task is delayed (end date passed and not completed)
                    $taskStatus = $task['status'] ?? 'todo';
                    if ($taskEndDate) {
                        try {
                            $endDate = \Carbon\Carbon::parse($taskEndDate)->startOfDay();
                            $isDelayed = $endDate->lt(\Carbon\Carbon::today()) && $taskStatus !== 'completed';
                        } catch (\Exception $e) {
                            $isDelayed = false;
                        }
                    }
                    
                    // For Team/Staff: only show their assigned tasks
                    // For Project Manager: show all tasks in their projects
                    $shouldInclude = false;
                    
                    $taskAssignedIds = [];
                    if (!empty($task['assigned_user_id'])) $taskAssignedIds[] = (int)$task['assigned_user_id'];
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        foreach ($task['assigned_user_ids'] as $id) $taskAssignedIds[] = (int)$id;
                    }
                    $taskAssignedIds = array_unique($taskAssignedIds);

                    if ($isSuperAdmin || $isAdmin || $isResourceManager || $isProjectManager) {
                        $shouldInclude = true; // Show all tasks in relevant projects
                    } else {
                        $shouldInclude = in_array((int)$user->id, $taskAssignedIds);
                    }
                    
                    if ($shouldInclude) {
                        $taskStatus = $task['status'] ?? 'todo';
                        $taskName = $task['task_name'] ?? $task['name'] ?? 'Unnamed Task';
                        
                        if ($type === 'delayed') {
                            if ($isDelayed) {
                                $tasks[] = [
                                    'project_id' => $project->id,
                                    'project_name' => $project->name,
                                    'task_index' => $index,
                                    'task_name' => $taskName,
                                    'status' => $taskStatus,
                                    'due_date' => $taskEndDate,
                                    'end_date' => $taskEndDate,
                                    'estimated_hours' => $task['required_hours'] ?? $task['estimated_hours'] ?? null,
                                    'assigned_user_id' => $assignedUserId,
                                ];
                            }
                        } elseif ($type === 'all' || 
                            ($type === 'pending' && $taskStatus !== 'completed' && $taskStatus !== 'in_progress' && $taskStatus !== 'in-progress') ||
                            ($type === 'ongoing' && ($taskStatus === 'in_progress' || $taskStatus === 'in-progress')) ||
                            ($type === 'completed' && $taskStatus === 'completed')) {
                            
                            $tasks[] = [
                                'project_id' => $project->id,
                                'project_name' => $project->name,
                                'task_index' => $index,
                                'task_name' => $taskName,
                                'status' => $taskStatus,
                                'due_date' => $taskEndDate,
                                'end_date' => $taskEndDate,
                                'estimated_hours' => $task['required_hours'] ?? $task['estimated_hours'] ?? null,
                                'assigned_user_id' => $assignedUserId,
                            ];
                        }
                    }
                }
            }
        }
        
        // Manual pagination for tasks (10 per page)
        $page = (int) $request->get('page', 1);
        $perPage = 10;
        $total = count($tasks);
        $offset = ($page - 1) * $perPage;
        $itemsForCurrentPage = array_slice($tasks, $offset, $perPage);

        $paginator = new LengthAwarePaginator(
            $itemsForCurrentPage,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
        
        return response()->json($paginator);
    }

    /**
     * API: Get budget breakdown
     */
    public function getBudgetDetails(Request $request)
    {
        $user = Auth::user();
        
        $query = Project::query();
        
        if ($user->hasRole('super-admin')) {
            // All projects
        } elseif ($user->company_id) {
            // Check if user's company is a partner company
            $userCompany = Company::find($user->company_id);
            $isPartnerCompany = $userCompany && $userCompany->isPartnerCompany();
            
            if ($isPartnerCompany || $user->type === 'partner') {
                // Partner company: Get projects where their resources are assigned
                $partnerCompanyUserIds = User::where('company_id', $user->company_id)->pluck('id')->toArray();
                
                // Also get users from teams belonging to this company
                $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.company_id', $user->company_id)
                    ->pluck('team_user.user_id')
                    ->toArray();
                
                $partnerCompanyUserIds = array_unique(array_merge($partnerCompanyUserIds, $teamUserIds));
                
                if (!empty($partnerCompanyUserIds)) {
                    // Get project IDs from resource allocations
                    $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $partnerCompanyUserIds)
                        ->where('booking_type', 'hard')
                        ->pluck('project_id')
                        ->unique()
                        ->toArray();
                    
                    // Get project IDs from work_plan where partner resources are assigned
                    $allProjects = Project::whereNotNull('work_plan')->get();
                    $projectIdsFromWorkPlan = [];
                    
                    foreach ($allProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (is_array($workPlan)) {
                            foreach ($workPlan as $task) {
                                $taskAssignedIds = [];
                                if (!empty($task['assigned_user_id'])) $taskAssignedIds[] = (int)$task['assigned_user_id'];
                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    foreach ($task['assigned_user_ids'] as $id) $taskAssignedIds[] = (int)$id;
                                }
                                
                                $matchesPartner = false;
                                foreach ($taskAssignedIds as $id) {
                                    if (in_array($id, $partnerCompanyUserIds)) {
                                        $matchesPartner = true;
                                        break;
                                    }
                                }
                                
                                if ($matchesPartner) {
                                    $projectIdsFromWorkPlan[] = $project->id;
                                    break;
                                }
                            }
                        }
                    }
                    
                    $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                    
                    if (!empty($allProjectIds)) {
                        $query->whereIn('id', $allProjectIds);
                    } else {
                        $query->where('id', 0); // No projects found
                    }
                } else {
                    $query->where('id', 0); // No users found
                }
            } else {
                // Regular company
                $query->where('company_id', $user->company_id);
            }
        } else {
            return response()->json(['data' => []]);
        }
        
        // Exclude planned projects from budget breakdown
        $query->where('status', '!=', 'planned');
        
        $projects = $query->with(['projectManager', 'company'])
            ->select('id', 'name', 'budget', 'status', 'start_date', 'end_date')
            ->orderBy('budget', 'desc')
            ->get();
        
        $breakdown = $projects->map(function($project) {
            return [
                'id' => $project->id,
                'name' => $project->name,
                'budget' => $project->budget,
                'status' => $project->status,
                'start_date' => $project->start_date,
                'end_date' => $project->end_date,
            ];
        })->values()->all();

        // Manual pagination for budget breakdown (10 per page)
        $page = (int) $request->get('page', 1);
        $perPage = 10;
        $total = count($breakdown);
        $offset = ($page - 1) * $perPage;
        $itemsForCurrentPage = array_slice($breakdown, $offset, $perPage);

        $paginator = new LengthAwarePaginator(
            $itemsForCurrentPage,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
        
        return response()->json($paginator);
    }
}