<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Country;
use App\Models\Service;
use App\Models\User;
use App\Models\Site;
use App\Models\Equipment;
use App\Models\ProjectService;
use App\Models\ProjectServiceEquipment;
use App\Models\ResourceAllocation;
use App\Models\ProjectTaskAttachment;
use App\Models\AvailabilityCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Arr; // add at top if you use Arr::last
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Helpers\MailSettingsHelper;
use App\Services\EmailTemplateService;
use App\Notifications\ProjectNotification;
use Illuminate\Support\Facades\Notification;

use App\Models\PortalClient;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['company', 'projectManager']);
        
        // Search functionality
        if ($request->has('q') && $request->q) {
            $searchTerm = $request->q;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('country', 'like', "%{$searchTerm}%")
                  ->orWhereHas('company', function($companyQuery) use ($searchTerm) {
                      $companyQuery->where('name', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('projectManager', function($pmQuery) use ($searchTerm) {
                      $pmQuery->where('name', 'like', "%{$searchTerm}%")
                              ->orWhere('email', 'like', "%{$searchTerm}%");
                  });
            });
        }
        
        // Filter by Project Manager (Only for Admin, RM, RM Head, and PM Head - NOT for Project Managers)
        if ($request->has('project_manager_id') && $request->project_manager_id) {
            // Project Managers should not be able to filter by other Project Managers
            $canFilterByPM = $user->hasRole('admin') || 
                           $user->hasRole('Resource Manager') || 
                           $user->hasRole('RM Head') ||
                           $user->hasRole('Project Manager Head');
            
            if ($canFilterByPM) {
                $query->where('project_manager_id', $request->project_manager_id);
            }
            // If user is a Project Manager trying to use this filter, ignore it (they'll only see their own projects anyway)
        }
        
        // Check if user belongs to a partner company
        $isPartnerCompany = false;
        if ($user->company_id) {
            $isPartnerCompany = User::where('company_id', $user->company_id)
                ->where('type', 'partner')
                ->exists();
        }
        
        // Filter by company if user has company_id (but not for partner company)
        if ($user->company_id && !$isPartnerCompany) {
            $query->where('company_id', $user->company_id);
        }
        
        // Partner company users (type='partner' OR belongs to partner company): Show only projects where their company's resources are collaborating
        if ($user->type === 'partner' || $isPartnerCompany) {
            // Get all users from partner's company (through company_id or teams)
            $companyUserIds = [];
            
            if ($user->company_id) {
                // Get users directly from the same company
                $companyUserIds = User::where('company_id', $user->company_id)
                    ->pluck('id')
                    ->toArray();
                
                // Also get users from teams belonging to this company
                $teamUserIds = DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.company_id', $user->company_id)
                    ->pluck('team_user.user_id')
                    ->toArray();
                
                $companyUserIds = array_unique(array_merge($companyUserIds, $teamUserIds));
            } else {
                // If no company_id, check teams where user is a member
                $userTeamIds = $user->teams->pluck('id')->toArray();
                if (!empty($userTeamIds)) {
                    $companyUserIds = User::whereHas('teams', function($q) use ($userTeamIds) {
                        $q->whereIn('teams.id', $userTeamIds);
                    })->pluck('id')->toArray();
                }
            }
            
            if (!empty($companyUserIds)) {
                // Get project IDs where any of these company users have resource allocations
                // Note: ResourceAllocation might have old records, so we primarily rely on work_plan check below
                $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $companyUserIds)
                    ->where('booking_type', 'hard') // Only check hard bookings as they represent actual current assignments
                    ->pluck('project_id')
                    ->unique()
                    ->toArray();
                
                // Also check work_plan JSON for assigned_user_id from company users (only non-null assignments)
                $projectIdsFromWorkPlan = [];
                if (!empty($companyUserIds)) {
                    $allProjects = Project::whereNotNull('work_plan')->get();
                    foreach ($allProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (is_array($workPlan)) {
                            foreach ($workPlan as $task) {
                                // Check both single and multiple user assignments
                                $assignedUserIds = [];
                                if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== null) {
                                    $assignedUserIds[] = $task['assigned_user_id'];
                                }
                                if (isset($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                                }
                                foreach ($assignedUserIds as $assignedUserId) {
                                    if (in_array($assignedUserId, $companyUserIds)) {
                                        $projectIdsFromWorkPlan[] = $project->id;
                                        break 2; // Found assignment, no need to check other tasks
                                    }
                                }
                            }
                        }
                    }
                    $projectIdsFromWorkPlan = array_unique($projectIdsFromWorkPlan);
                }
                
                $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                
                if (!empty($allProjectIds)) {
                    // Partner: show tasks (like Team), not project list
                    $companyUserIdsInt = array_map('intval', $companyUserIds);
                    $partnerProjects = Project::whereIn('id', $allProjectIds)
                        ->whereIn('status', ['in_progress', 'completed'])
                        ->get();
                    $partnerTasks = [];
                    foreach ($partnerProjects as $project) {
                        $workPlan = $project->work_plan ?? [];
                        if (!is_array($workPlan)) continue;
                        foreach ($workPlan as $index => $task) {
                            if (!is_array($task)) continue;
                            $assignedUserIds = [];
                            if (!empty($task['assigned_user_id'])) $assignedUserIds[] = (int)$task['assigned_user_id'];
                            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                foreach ($task['assigned_user_ids'] as $id) $assignedUserIds[] = (int)$id;
                            }
                            $assignedUserIds = array_unique($assignedUserIds);
                            foreach ($assignedUserIds as $uid) {
                                if (in_array($uid, $companyUserIdsInt)) {
                                    $task['project_name'] = $project->name;
                                    $task['project_id'] = $project->id;
                                    $task['task_index'] = $index;
                                    $partnerTasks[] = $task;
                                    break;
                                }
                            }
                        }
                    }
                    $tasks = collect($partnerTasks)->sortByDesc(function ($t) {
                        return $t['start_date'] ?? '0000-00-00';
                    });
                    return view('resources.projects.my-tasks', compact('tasks'));
                } else {
                    // No projects found for this partner's resources
                    $query->where('id', 0); // Return empty result
                }
            } else {
                // No company users found
                $query->where('id', 0); // Return empty result
            }
        }
        
        // Role-based filtering
        $roleName = strtolower($user->roles->first()?->name ?? '');
        
        // Admin: Show all projects (no status filter) - but only if not partner admin
        if ($user->hasRole('admin') && $user->type !== 'partner') {
            // No additional filtering - show all projects
        }
        // Resource Manager: Show only projects where their team's resources are assigned
        elseif ($roleName === 'resource manager') {
            // Get all teams managed by this Resource Manager
            $managedTeams = \App\Models\Team::where('resource_manager_id', $user->id)->get();
            
            if ($managedTeams->isEmpty()) {
                // No teams managed - return empty result
                $query->where('id', 0);
            } else {
                // Get all user IDs from managed teams
                $teamUserIds = [];
                foreach ($managedTeams as $team) {
                    $teamUserIds = array_merge($teamUserIds, $team->users->pluck('id')->toArray());
                }
                $teamUserIds = array_unique($teamUserIds);
                
                if (empty($teamUserIds)) {
                    // No users in teams - return empty result
                    $query->where('id', 0);
                } else {
                    // Find projects where any task has assigned users from these teams
                    $projectsWithTeamResources = [];
                    $allProjects = Project::whereNotNull('work_plan')->get();
                    
                    foreach ($allProjects as $proj) {
                        $workPlan = $proj->work_plan ?? [];
                        if (is_array($workPlan) && !empty($workPlan)) {
                            foreach ($workPlan as $task) {
                                // Get all assigned user IDs (single or multiple)
                                $assignedUserIds = [];
                                if (!empty($task['assigned_user_id'])) {
                                    $assignedUserIds[] = $task['assigned_user_id'];
                                }
                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                    $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                                }
                                $assignedUserIds = array_unique($assignedUserIds);
                                
                                // Check if any assigned user belongs to Resource Manager's teams
                                foreach ($assignedUserIds as $assignedUserId) {
                                    if (in_array($assignedUserId, $teamUserIds)) {
                                        $projectsWithTeamResources[] = $proj->id;
                                        break 2; // Found assignment, no need to check other tasks
                                    }
                                }
                            }
                        }
                    }
                    
                    $projectsWithTeamResources = array_unique($projectsWithTeamResources);
                    
                    if (!empty($projectsWithTeamResources)) {
                        // Show only projects where team resources are assigned
                        $query->whereIn('id', $projectsWithTeamResources);
                    } else {
                        // No projects found with team resources
                        $query->where('id', 0);
                    }
                }
            }
        }
        // Team (Resources): Show only tasks assigned to them across all projects
        elseif ($roleName === 'team' && $user->type !== 'partner' && !$isPartnerCompany) {
            $myTasks = [];
            $allProjects = Project::whereNotNull('work_plan')->get();

            foreach ($allProjects as $project) {
                $workPlan = $project->work_plan ?? [];
                if (!is_array($workPlan)) continue;

                foreach ($workPlan as $index => $task) {
                    if (!is_array($task)) continue;

                    $assignedUserIds = [];
                    if (!empty($task['assigned_user_id'])) $assignedUserIds[] = (int)$task['assigned_user_id'];
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        foreach ($task['assigned_user_ids'] as $id) $assignedUserIds[] = (int)$id;
                    }
                    
                    if (in_array((int)$user->id, array_unique($assignedUserIds))) {
                        $task['project_name'] = $project->name;
                        $task['project_id'] = $project->id;
                        $task['task_index'] = $index;
                        $myTasks[] = $task;
                    }
                }
            }

            $tasks = collect($myTasks)->sortByDesc(function($task) {
                return $task['start_date'] ?? '0000-00-00';
            });

            return view('resources.projects.my-tasks', compact('tasks'));
        }
        // Partner Companies: Show only in_progress and completed projects (already filtered by company resources above)
        // Note: Status filter already applied in partner company section above
        // Project Manager: Show only their own projects (including temporary assignments where they are current or original PM)
        elseif ($roleName === 'project manager') {
            $query->where(function ($q) use ($user) {
                $q->where('project_manager_id', $user->id)
                  ->orWhere(function ($sub) use ($user) {
                      $sub->where('original_project_manager_id', $user->id)
                          ->where('is_temporary_pm', true);
                  });
            });
        }
        
        $projects = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        
        // Get list of Project Managers for filter dropdown
        $projectManagers = User::whereHas('roles', function($q) {
            $q->where('name', 'Project Manager');
        })
        ->where('is_active', true);
        
        // Filter by company if user has company_id (but not for partner company)
        if ($user->company_id && !$isPartnerCompany) {
            $projectManagers->where('company_id', $user->company_id);
        }
        
        $projectManagers = $projectManagers->orderBy('name')->get();
        
        // Add simple flags for pending requests and unassigned tasks (works for all roles: Admin, Resource Manager, Project Manager, Team)
        $projects->getCollection()->transform(function ($project) {
            $workPlan = $project->work_plan ?? [];
            $hasPending = false;
            $hasUnassigned = false;
            $requestCount = 0;
            $unassignedCount = 0;
            
            if (is_array($workPlan) && !empty($workPlan)) {
                foreach ($workPlan as $task) {
                    // Check pending requests
                    if (isset($task['unavailability_request']) && ($task['unavailability_request']['status'] ?? null) === 'pending') {
                        $hasPending = true;
                        $requestCount++;
                    }
                    if (isset($task['reschedule_request']) && ($task['reschedule_request']['status'] ?? null) === 'pending') {
                        $hasPending = true;
                        $requestCount++;
                    }
                    
                    // Check unassigned tasks
                    $taskStatus = $task['status'] ?? 'todo';
                    
                    // Get all assigned user IDs (single or multiple)
                    $assignedUserIds = [];
                    if (!empty($task['assigned_user_id'])) {
                        $assignedUserIds[] = $task['assigned_user_id'];
                    }
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                    }
                    $hasAssignedUsers = !empty($assignedUserIds);
                    
                    // If task has required_hours but no assigned users, it needs assignment
                    if (isset($task['required_hours']) && $task['required_hours'] > 0 && 
                        !$hasAssignedUsers &&
                        $taskStatus !== 'completed') {
                        $hasUnassigned = true;
                        $unassignedCount++;
                    }
                    
                    // Also check if unavailability was approved (resource was unassigned)
                    if (isset($task['unavailability_request']) && 
                        ($task['unavailability_request']['status'] ?? null) === 'approved' &&
                        ($assignedUserId === null || $assignedUserId === '') &&
                        $taskStatus !== 'completed') {
                        $hasUnassigned = true;
                        $unassignedCount++;
                    }
                }
            }
            
            $project->has_pending_requests = $hasPending;
            $project->has_unassigned_tasks = $hasUnassigned;
            $project->pending_requests_count = $requestCount;
            $project->unassigned_tasks_count = $unassignedCount;
            return $project;
        });
        
        return view('resources.projects', compact('projects', 'projectManagers'));
    }

    /**
     * Start a project (change status from planned to in_progress)
     * For Resource Manager role
     */
    // Get project work plan (for step-by-step confirmation)
    public function getProjectWorkPlan(Project $project)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager
            if (!$user->hasRole('Resource Manager')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized.'
                ], 403);
            }
            
            return response()->json([
                'success' => true,
                'project' => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'work_plan' => $project->work_plan ?? []
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Check task availability (step by step)
    public function checkTaskAvailability(Request $request, Project $project)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager
            if (!$user->hasRole('Resource Manager')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Resource Managers can confirm projects.'
                ], 403);
            }
            
            // Get Resource Manager's teams and their users
            $managedTeams = \App\Models\Team::where('resource_manager_id', $user->id)->get();
            $teamUserIds = [];
            foreach ($managedTeams as $team) {
                $teamUserIds = array_merge($teamUserIds, $team->users->pluck('id')->toArray());
            }
            $teamUserIds = array_unique($teamUserIds);
            
            $taskIndex = $request->input('task_index', 0);
            $workPlan = $project->work_plan ?? [];
            
            if (empty($workPlan) || !is_array($workPlan) || !isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found.'
                ], 404);
            }
            
            $task = $workPlan[$taskIndex];
            if (!is_array($task)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid task data.'
                ], 400);
            }
            
            // Get all assigned user IDs (single or multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = $task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            // Filter to only check users from Resource Manager's teams
            $teamAssignedUserIds = array_intersect($assignedUserIds, $teamUserIds);
            $nonTeamAssignedUserIds = array_diff($assignedUserIds, $teamUserIds);
            
            $taskStartDate = $task['start_date'] ?? null;
            $taskEndDate = $task['end_date'] ?? null;
            $taskName = $task['task_name'] ?? 'Unknown Task';
            
            // If no team users are assigned, skip this task (not relevant for this Resource Manager)
            if (empty($teamAssignedUserIds)) {
                // Check if there are any assigned users at all
                if (empty($assignedUserIds)) {
                    return response()->json([
                        'success' => false,
                        'is_available' => false,
                        'message' => 'Task does not have assigned user or start date.',
                        'task_name' => $taskName,
                        'task_index' => $taskIndex
                    ]);
                } else {
                    // Task has users assigned but none from this Resource Manager's teams
                    // Skip this task silently - it will be confirmed by the respective Resource Manager
                    return response()->json([
                        'success' => true,
                        'is_available' => true,
                        'message' => 'Task assigned to other Resource Manager\'s resources. This will be confirmed separately.',
                        'task_name' => $taskName,
                        'task_index' => $taskIndex,
                        'user_name' => 'Other Resource Manager\'s resources',
                        'skip_check' => true,
                        'not_managed_by_you' => true
                    ]);
                }
            }
            
            if (!$taskStartDate) {
                return response()->json([
                    'success' => false,
                    'is_available' => false,
                    'message' => 'Task does not have start date.',
                    'task_name' => $taskName,
                    'task_index' => $taskIndex
                ]);
            }
            
            // Check availability for each team user (only check users from Resource Manager's teams)
            $startDate = \Carbon\Carbon::parse($taskStartDate);
            $endDate = $taskEndDate ? \Carbon\Carbon::parse($taskEndDate) : $startDate->copy();
            $dayOfWeek = strtolower($startDate->format('l'));
            
            // Check availability for each team user
            $hasAtLeastOneAvailableUser = false;
            $unavailableReasons = [];
            $availableUserNames = [];
            
            foreach ($teamAssignedUserIds as $teamUserId) {
                $userReason = '';
                
                // FIRST: Check is_confirmed = 1 AND status = 'in_progress' projects
                $hasWorkPlanConflict = false;
                $conflictingProjectName = null;
                
                try {
                    $confirmedInProgressProjects = Project::where('is_confirmed', 1)
                        ->where('status', 'in_progress')
                        ->where('id', '!=', $project->id)
                        ->whereNotNull('work_plan')
                        ->select('id', 'name', 'work_plan')
                        ->get();
                    
                    foreach ($confirmedInProgressProjects as $otherProject) {
                        $otherWorkPlan = $otherProject->work_plan ?? [];
                        if (is_array($otherWorkPlan)) {
                            foreach ($otherWorkPlan as $otherTask) {
                                if (!is_array($otherTask)) {
                                    continue;
                                }
                                
                                // Get other task's assigned user IDs (single or multiple)
                                $otherTaskUserIds = [];
                                if (!empty($otherTask['assigned_user_id'])) {
                                    $otherTaskUserIds[] = $otherTask['assigned_user_id'];
                                }
                                if (!empty($otherTask['assigned_user_ids']) && is_array($otherTask['assigned_user_ids'])) {
                                    $otherTaskUserIds = array_merge($otherTaskUserIds, $otherTask['assigned_user_ids']);
                                }
                                
                                $otherTaskStartDate = $otherTask['start_date'] ?? null;
                                $otherTaskEndDate = $otherTask['end_date'] ?? null;
                                $otherTaskStatus = $otherTask['status'] ?? 'todo';
                                
                                // Check if this team user is in other task's assigned users
                                if (in_array($teamUserId, $otherTaskUserIds) && $otherTaskStatus !== 'completed') {
                                    if ($otherTaskStartDate && $otherTaskEndDate) {
                                        try {
                                            $otherStart = \Carbon\Carbon::parse($otherTaskStartDate);
                                            $otherEnd = \Carbon\Carbon::parse($otherTaskEndDate);
                                            
                                            if ($startDate->format('Y-m-d') <= $otherEnd->format('Y-m-d') && 
                                                $endDate->format('Y-m-d') >= $otherStart->format('Y-m-d')) {
                                                $hasWorkPlanConflict = true;
                                                $conflictingProjectName = $otherProject->name ?? 'Unknown Project';
                                                break 2;
                                            }
                                        } catch (\Exception $e) {
                                            continue;
                                        }
                                    }
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Error checking work plan conflicts", [
                        'error' => $e->getMessage()
                    ]);
                }
                
                // SECOND: Check ResourceAllocation conflicts
                $conflictingAllocations = ResourceAllocation::join('projects', 'resource_allocations.project_id', '=', 'projects.id')
                    ->where('resource_allocations.user_id', $teamUserId)
                    ->where(function($query) {
                        $query->where('projects.is_confirmed', 1)
                              ->orWhere('projects.status', 'in_progress');
                    })
                    ->where('resource_allocations.booking_type', 'hard')
                    ->where('resource_allocations.project_id', '!=', $project->id)
                    ->whereNotNull('resource_allocations.start_date')
                    ->whereNotNull('resource_allocations.end_date')
                    ->where(function($query) use ($startDate, $endDate) {
                        $query->where(function($q) use ($startDate, $endDate) {
                            $q->where('resource_allocations.end_date', '>=', $startDate->format('Y-m-d'))
                              ->where('resource_allocations.start_date', '<=', $endDate->format('Y-m-d'));
                        });
                    })
                    ->select('resource_allocations.*')
                    ->get();
                
                $hasAllocationConflict = $conflictingAllocations->count() > 0 || $hasWorkPlanConflict;
                
                // Check weekly availability calendar
                $availabilityCalendar = AvailabilityCalendar::where('user_id', $teamUserId)
                    ->where('day', $dayOfWeek)
                    ->first();
                
                $isUnavailableOnDay = false;
                if ($availabilityCalendar) {
                    if (in_array($availabilityCalendar->status, ['unavailable', 'booked', 'holiday'])) {
                        $isUnavailableOnDay = true;
                    }
                }
                
                $userIsAvailable = !($hasAllocationConflict || $isUnavailableOnDay);
                
                if ($userIsAvailable) {
                    $hasAtLeastOneAvailableUser = true; // At least one user is available
                    $teamUser = User::find($teamUserId);
                    if ($teamUser) {
                        $availableUserNames[] = $teamUser->name;
                    }
                } else {
                    // Track reason for this user
                    if ($hasWorkPlanConflict && $conflictingProjectName) {
                        $userReason = "User already assigned in project: {$conflictingProjectName}";
                    } elseif ($hasAllocationConflict) {
                        $userReason = 'User already allocated on this day';
                    } else {
                        $userReason = 'User unavailable on this day (calendar)';
                    }
                    $unavailableReasons[] = $userReason;
                }
            }
            
            // Determine final availability - task is available if at least one team user is available
            $isAvailable = $hasAtLeastOneAvailableUser;
            $userName = !empty($availableUserNames) ? implode(', ', $availableUserNames) : 'Team Resource';
            
            $reason = '';
            $nextAvailabilityDate = null;
            
            if (!$isAvailable) {
                $reason = !empty($unavailableReasons) ? implode('; ', array_unique($unavailableReasons)) : 'Team resources unavailable';
            }
            
            // Build response message
            $message = $isAvailable ? 'Team resources are available' : $reason;
            if (!empty($nonTeamAssignedUserIds)) {
                $message .= ' (Note: Some assigned resources are managed by other Resource Managers)';
            }
            
            return response()->json([
                'success' => true,
                'is_available' => $isAvailable,
                'message' => $message,
                'reason' => $reason,
                'task_name' => $taskName,
                'task_index' => $taskIndex,
                'user_name' => $userName,
                'next_availability_date' => $nextAvailabilityDate
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'is_available' => false,
                'message' => 'Error checking availability: ' . $e->getMessage(),
                'task_name' => $taskName ?? 'Unknown Task',
                'task_index' => $taskIndex ?? 0
            ], 500);
        }
    }

    public function startProject(Request $request, Project $project)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager
            if (!$user->hasRole('Resource Manager')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Resource Managers can confirm projects.'
                ], 403);
            }
            
            // Check if project belongs to user's company
            if ($user->company_id && $project->company_id != $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. You can only confirm projects from your company.'
                ], 403);
            }
            
            // Check if project is in planned status
            if ($project->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot confirm a completed project.'
                ], 400);
            }
            
            // Check all assigned resources availability
            $workPlan = $project->work_plan ?? [];
            $unavailableResources = [];
            
            if (!empty($workPlan) && is_array($workPlan)) {
                foreach ($workPlan as $taskIndex => $task) {
                    if (!is_array($task)) {
                        continue;
                    }
                    
                    $assignedUserId = $task['assigned_user_id'] ?? null;
                    $taskStartDate = $task['start_date'] ?? null;
                    $taskEndDate = $task['end_date'] ?? null;
                    $taskName = $task['task_name'] ?? 'Unknown Task';
                    
                    if ($assignedUserId && $taskStartDate) {
                        try {
                            $startDate = \Carbon\Carbon::parse($taskStartDate);
                            $endDate = $taskEndDate ? \Carbon\Carbon::parse($taskEndDate) : $startDate->copy();
                            $dayOfWeek = strtolower($startDate->format('l'));
                            
                // Check ResourceAllocation conflicts (hard bookings) - from confirmed OR in_progress projects
                // Check if task date range overlaps with any existing hard booking allocations
                // Use join instead of whereHas for better performance and reliability
                $hasAllocationConflict = ResourceAllocation::join('projects', 'resource_allocations.project_id', '=', 'projects.id')
                    ->where('resource_allocations.user_id', $assignedUserId)
                    ->where(function($query) {
                        // Check confirmed projects OR in_progress projects
                        $query->where('projects.is_confirmed', 1)
                              ->orWhere('projects.status', 'in_progress');
                    })
                    ->where('resource_allocations.booking_type', 'hard')
                    ->where('resource_allocations.project_id', '!=', $project->id) // Exclude current project
                    ->whereNotNull('resource_allocations.start_date') // Ensure start_date is not null
                    ->whereNotNull('resource_allocations.end_date') // Ensure end_date is not null
                    ->where(function($query) use ($startDate, $endDate) {
                        // Check for date range overlap: task overlaps with allocation if:
                        // task_start <= allocation_end AND task_end >= allocation_start
                        $query->where(function($q) use ($startDate, $endDate) {
                            $q->where('resource_allocations.end_date', '>=', $startDate->format('Y-m-d'))
                              ->where('resource_allocations.start_date', '<=', $endDate->format('Y-m-d'));
                        });
                    })
                    ->exists();
                            
                            // Check if user is assigned to another project's task on the same start date
                            $hasOtherProjectTaskConflict = false;
                            $otherProjectName = null;
                            
                            try {
                                $allProjects = Project::whereNotNull('work_plan')
                                    ->where('id', '!=', $project->id)
                                    ->where(function($query) {
                                        // Check confirmed projects OR in_progress projects
                                        $query->where('is_confirmed', 1)
                                              ->orWhere('status', 'in_progress');
                                    })
                                    ->select('id', 'name', 'work_plan')
                                    ->get();
                                    
                                foreach ($allProjects as $otherProject) {
                                    // Check if this project has hard booking resource allocations
                                    $hasHardBooking = ResourceAllocation::where('project_id', $otherProject->id)
                                        ->where('booking_type', 'hard')
                                        ->exists();
                                    
                                    if (!$hasHardBooking) {
                                        continue;
                                    }
                                    
                                    $otherWorkPlan = $otherProject->work_plan ?? [];
                                    if (is_array($otherWorkPlan)) {
                                        foreach ($otherWorkPlan as $otherTask) {
                                            if (!is_array($otherTask)) {
                                                continue;
                                            }
                                            
                                            $otherTaskAssignedUserId = $otherTask['assigned_user_id'] ?? null;
                                            $otherTaskStartDateValue = $otherTask['start_date'] ?? null;
                                            $otherTaskEndDate = $otherTask['end_date'] ?? null;
                                            $otherTaskStatus = $otherTask['status'] ?? 'todo';
                                            
                                            if ($otherTaskAssignedUserId == $assignedUserId && $otherTaskStatus !== 'completed') {
                                                if ($otherTaskStartDateValue && $otherTaskEndDate) {
                                                    try {
                                                        $otherTaskStart = \Carbon\Carbon::parse($otherTaskStartDateValue);
                                                        $otherTaskEnd = \Carbon\Carbon::parse($otherTaskEndDate);
                                                        
                                                        // Check for date range overlap: task overlaps if:
                                                        // task_start <= other_task_end AND task_end >= other_task_start
                                                        if ($startDate->format('Y-m-d') <= $otherTaskEnd->format('Y-m-d') && 
                                                            $endDate->format('Y-m-d') >= $otherTaskStart->format('Y-m-d')) {
                                                            $hasOtherProjectTaskConflict = true;
                                                            $otherProjectName = $otherProject->name ?? 'Unknown Project';
                                                            break 2;
                                                        }
                                                    } catch (\Exception $e) {
                                                        continue;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            } catch (\Exception $e) {
                                \Log::warning("Error checking other project conflicts", [
                                    'error' => $e->getMessage()
                                ]);
                            }
                            
                            // Check weekly availability calendar
                            $availabilityCalendar = AvailabilityCalendar::where('user_id', $assignedUserId)
                                ->where('day', $dayOfWeek)
                                ->first();
                            
                            $isUnavailableOnDay = false;
                            if ($availabilityCalendar) {
                                if (in_array($availabilityCalendar->status, ['unavailable', 'booked', 'holiday'])) {
                                    $isUnavailableOnDay = true;
                                }
                            }
                            
                            // If resource is unavailable, add to list
                            if ($hasAllocationConflict || $hasOtherProjectTaskConflict || $isUnavailableOnDay) {
                                $assignedUser = User::find($assignedUserId);
                                $userName = $assignedUser ? $assignedUser->name : 'Unknown User';
                                
                                $reason = '';
                                if ($hasWorkPlanConflict && $conflictingProjectName) {
                                    $reason = "Already assigned in project: {$conflictingProjectName}";
                                } elseif ($hasOtherProjectTaskConflict && $otherProjectName) {
                                    $reason = "Already occupied in another project: {$otherProjectName}";
                                } elseif ($hasAllocationConflict) {
                                    $reason = 'Already allocated on this day';
                                } else {
                                    $reason = 'Unavailable on this day (calendar)';
                                }
                                
                                $unavailableResources[] = [
                                    'user' => $userName,
                                    'task' => $taskName,
                                    'reason' => $reason
                                ];
                            }
                        } catch (\Exception $e) {
                            \Log::warning("Error checking resource availability", [
                                'error' => $e->getMessage(),
                                'task_index' => $taskIndex
                            ]);
                        }
                    }
                }
            }
            
            // If any resources are unavailable, return error with warning to reassign
            if (!empty($unavailableResources)) {
                $message = '⚠️ Warning: Some assigned resources are not available. Please reassign them before confirming the project.\n\nUnavailable Resources:\n';
                foreach ($unavailableResources as $resource) {
                    $message .= "• {$resource['user']} (Task: {$resource['task']})\n  Reason: {$resource['reason']}\n\n";
                }
                $message .= 'Please reassign these resources and try again.';
                
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'unavailable_resources' => $unavailableResources,
                    'requires_reassignment' => true
                ], 400);
            }
            
            // Mark this Resource Manager's resources as confirmed
            // Store confirmed RM IDs in project metadata
            $confirmedRMs = $project->confirmed_resource_managers ?? [];
            if (!in_array($user->id, $confirmedRMs)) {
                $confirmedRMs[] = $user->id;
            }
            $project->confirmed_resource_managers = $confirmedRMs;
            
            // Check if all Resource Managers with assigned resources have confirmed
            $allRMsConfirmed = $this->checkAllResourceManagersConfirmed($project);
            
            // Only update project status if ALL Resource Managers have confirmed
            if ($allRMsConfirmed) {
                $oldStatus = $project->status;
                $project->status = 'in_progress';
                $project->is_confirmed = 1;
                $project->stage = 'close_win';

                // Notify Client Portal User
                if ($project->portal_client_id) {
                    $client = \App\Models\PortalClient::find($project->portal_client_id);
                    if ($client) {
                        try {
                            \Mail::send('emails.project_confirmation', [
                                'clientName' => $client->name,
                                'projectName' => $project->name,
                                'projectId' => $project->id
                            ], function($message) use ($client, $project) {
                                $message->to($client->email);
                                $message->subject("Project Confirmed: {$project->name}");
                            });
                        } catch (\Exception $e) {
                            \Log::error('Failed to send client portal confirmation email: ' . $e->getMessage());
                        }
                    }
                }
            } else {
                // Keep project in planned status but mark as partially confirmed
                $project->is_partially_confirmed = true;
            }
            $project->save();

            // Send email notification for project confirmation
            $recipients = $this->getProjectNotificationRecipients($project, true, true, true);
            
            if ($allRMsConfirmed) {
                $subject = "Project Confirmed and Started: {$project->name}";
                $message = "The project has been confirmed and started by all Resource Managers:\n\n";
                $message .= "Project Name: {$project->name}\n";
                $message .= "Status: {$project->status}\n";
                $message .= "All assigned resources are available.\n\n";
            } else {
                $subject = "Project Partially Confirmed: {$project->name}";
                $message = "Your team's resources have been confirmed for this project:\n\n";
                $message .= "Project Name: {$project->name}\n";
                $message .= "Status: {$project->status}\n";
                $message .= "Your team resources are available.\n\n";
                $message .= "Note: Other Resource Managers still need to confirm their resources before the project can start.\n\n";
            }
            
            $message .= "Assigned Resources (Your Team):\n";
            $workPlan = $project->work_plan ?? [];
            $managedTeams = \App\Models\Team::where('resource_manager_id', $user->id)->get();
            $teamUserIds = [];
            foreach ($managedTeams as $team) {
                $teamUserIds = array_merge($teamUserIds, $team->users->pluck('id')->toArray());
            }
            $teamUserIds = array_unique($teamUserIds);
            
            if (is_array($workPlan)) {
                foreach ($workPlan as $task) {
                    // Get all assigned user IDs (single or multiple)
                    $assignedUserIds = [];
                    if (isset($task['assigned_user_id']) && $task['assigned_user_id']) {
                        $assignedUserIds[] = $task['assigned_user_id'];
                    }
                    if (isset($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                    }
                    
                    // Only show users from this RM's teams
                    foreach ($assignedUserIds as $assignedUserId) {
                        if (in_array($assignedUserId, $teamUserIds)) {
                            $assignedUser = User::find($assignedUserId);
                            if ($assignedUser) {
                                $message .= "- {$assignedUser->name} (Task: " . ($task['task_name'] ?? 'N/A') . ")\n";
                            }
                        }
                    }
                }
            }
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notifications
            $notification = new ProjectNotification(
                'project_confirmed',
                'Project Confirmed and Started',
                "Project '{$project->name}' has been confirmed and started. All assigned resources are available.",
                $project,
                null,
                route('projects.show', $project),
                'iconoir:check-circle',
                'success'
            );
            Notification::send($recipients, $notification);
            
            // Update or create ResourceAllocation records for this project with 'hard' booking type
            // This ensures that finalized projects block resources for other projects
            if (!empty($workPlan) && is_array($workPlan)) {
                foreach ($workPlan as $taskIndex => $task) {
                    if (!is_array($task)) {
                        continue;
                    }
                    
                    $assignedUserId = $task['assigned_user_id'] ?? null;
                    $assignedUserIds = $task['assigned_user_ids'] ?? [];
                    $taskName = $task['task_name'] ?? null;
                    $taskStartDate = $task['start_date'] ?? null;
                    $taskEndDate = $task['end_date'] ?? null;
                    $requiredHours = $task['required_hours'] ?? 0;
                    
                    // Get all assigned user IDs (single or multiple)
                    $allAssignedUserIds = [];
                    if ($assignedUserId) {
                        $allAssignedUserIds[] = $assignedUserId;
                    }
                    if (is_array($assignedUserIds) && !empty($assignedUserIds)) {
                        $allAssignedUserIds = array_merge($allAssignedUserIds, $assignedUserIds);
                    }
                    $allAssignedUserIds = array_unique($allAssignedUserIds);
                    
                    if (!empty($allAssignedUserIds) && $taskName && $taskStartDate) {
                        $service = Service::where('name', $taskName)->first();
                        if ($service) {
                            // Ensure end_date is set - use start_date if end_date is null
                            $finalEndDate = $taskEndDate ?: $taskStartDate;
                            $hours = (float) $requiredHours;
                            
                            // Create ResourceAllocation for each assigned user
                            foreach ($allAssignedUserIds as $userId) {
                                $user = User::find($userId);
                                if ($user) {
                                    $rate = $user->per_hour_rate ?? 0;
                                    
                                    // Update existing or create new ResourceAllocation record
                                    $allocation = ResourceAllocation::updateOrCreate(
                                        [
                                            'project_id' => $project->id,
                                            'user_id' => $userId,
                                            'service_id' => $service->id,
                                        ],
                                        [
                                            'booking_type' => 'hard', // Always 'hard' for finalized projects
                                            'allocated_hours' => $hours,
                                            'start_date' => $taskStartDate,
                                            'end_date' => $finalEndDate, // Ensure end_date is never null
                                            'cost_per_hour' => $rate,
                                            'total_cost' => $hours * $rate,
                                        ]
                                    );
                                    
                                    // Debug logging
                                    \Log::info('ResourceAllocation created/updated on finalize', [
                                        'project_id' => $project->id,
                                        'user_id' => $userId,
                                        'service_id' => $service->id,
                                        'start_date' => $taskStartDate,
                                        'end_date' => $finalEndDate,
                                        'booking_type' => 'hard',
                                        'allocation_id' => $allocation->id,
                                    ]);
                                }
                            }
                        }
                    }
                }
            } else {
                // If no work plan, at least update existing allocations to 'hard'
                ResourceAllocation::where('project_id', $project->id)
                    ->update(['booking_type' => 'hard']);
            }
            
            $successMessage = $allRMsConfirmed 
                ? 'Project confirmed and finalized successfully. All Resource Managers have confirmed their resources. Project is now in progress.'
                : 'Your team resources have been confirmed successfully. Other Resource Managers still need to confirm their resources before the project can start.';
            
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'project' => $project,
                'all_rms_confirmed' => $allRMsConfirmed
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error confirming project: ' . $e->getMessage()
            ], 500);
        }
    }

    public function create()
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        
        // If user's company is a partner company, use owner company's ID
        if ($companyId) {
            $userCompany = \App\Models\Company::find($companyId);
            if ($userCompany && $userCompany->isPartnerCompany()) {
                $companyId = $userCompany->parent_company_id;
            }
        }
        
        $workStations = Site::where('company_id', $user->company_id)
            ->where('is_active', true)
            ->get();
        $projectManagers = User::role('Project Manager')
        ->where('company_id', $user->company_id)
        ->where('is_active', true)
        ->get();
        
        // Filter service categories by company_id
        $serviceCategoriesQuery = \App\Models\ServiceCategory::where('is_active', true);
        if ($companyId) {
            $serviceCategoriesQuery->where('company_id', $companyId);
        }
        $serviceCategories = $serviceCategoriesQuery->orderBy('sort_order')->get();
        $countries = Country::active()->orderBy('name')->get();
        
        // Get ALL services for the company
        $allServices = \App\Models\Service::where('company_id', $user->company_id)
            ->with(['equipments']) // Eager load equipments
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();
            
        // Get Portal Clients
        $portalClients = \App\Models\PortalClient::where('company_id', $user->company_id)->orderBy('name')->get();
            
        return view('resources.projects.create', compact('projectManagers', 'serviceCategories', 'workStations', 'countries', 'allServices', 'portalClients'));
    }



public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'country' => 'nullable|string|max:255',
        'project_manager_id' => 'nullable|exists:users,id',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'status' => 'required|in:planned,in_progress,completed',
        'stage' => 'nullable|in:opportunity,quote,negotiation,probability_above_60,close_win',
        'project_stage' => 'nullable|in:opportunity,proposal_sent,under_negotiation,high_probability,won',
        'service_category_id' => 'nullable|exists:service_categories,id',
        'parent_service_id' => 'nullable|exists:parent_services,id',
        'selected_services' => 'nullable|array',
        'selected_services.*' => 'exists:services,id',
        'work_plan' => 'nullable|array',
        'work_plan.*' => 'array',
        'work_plan.*.task_name' => 'required_with:work_plan|string|max:255',
        'work_plan.*.job_name' => 'required_with:work_plan|string|max:255',
        'work_plan.*.required_hours' => 'required_with:work_plan|numeric|min:0',
        'work_plan.*.start_date' => 'nullable|date',
        'work_plan.*.end_date' => 'nullable|date',
        'work_plan.*.predecessors' => 'nullable|string|max:255',
        'work_plan.*.notes' => 'nullable|string|max:1000',
        'work_plan.*.job_type' => 'required_with:work_plan|in:onsite,remote',
        'work_plan.*.work_station_id' => 'nullable|exists:sites,id',
        'work_plan.*.assigned_user_id' => 'nullable|exists:users,id',
        'work_plan.*.assigned_user_ids' => 'nullable|array',
        'work_plan.*.assigned_user_ids.*' => 'exists:users,id',
        'work_plan.*.equipment_ids' => 'nullable|array',
        'work_plan.*.equipment_ids.*' => 'exists:equipments,id',
        'work_plan.*.user_skills' => 'nullable|array',
        'work_plan_notes' => 'nullable|string|max:2000',
        'project_manager_margin' => 'nullable|numeric|min:0|max:100',
        'risk_allocation' => 'nullable|numeric|min:0|max:100',
        'selling_margin' => 'nullable|numeric|min:0|max:100',
        
        // Client Portal Validation
        'portal_client_id' => 'nullable|exists:portal_clients,id',
        'is_new_client' => 'nullable|boolean',
        'new_client_name' => 'required_if:is_new_client,true|nullable|string|max:255',
        'new_client_email' => 'required_if:is_new_client,true|nullable|email|unique:portal_clients,email',
        'new_client_password' => 'required_if:is_new_client,true|nullable|min:8',
        'new_client_profile' => 'nullable|string|max:1000',
    ]);

    try {
        DB::beginTransaction();

        // Work with plain variables, not $request->prop
        $workPlan = $request->input('work_plan', []);           // <-- key change
        $selectedServices = $request->input('selected_services', []);
        $projectStartDate = $request->input('start_date');
        $projectEndDate   = $request->input('end_date');

        // Handle Client Portal
        $portalClientId = $request->input('portal_client_id');
        
        if ($request->boolean('is_new_client')) {
            $rawPassword = $request->input('new_client_password');
            // Handle Profile Image
            $profileImagePath = null;
            if ($request->hasFile('new_client_profile_image')) {
                $file = $request->file('new_client_profile_image');
                $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
                $profileImagePath = $file->storeAs('profile_images', $filename, 'public');
            }

            $client = PortalClient::create([
                'company_id' => Auth::user()->company_id ?? null,
                'name' => $request->input('new_client_name'),
                'email' => $request->input('new_client_email'),
                'password' => Hash::make($rawPassword),
                'profile' => $request->input('new_client_profile'),
                'profile_image' => $profileImagePath,
                'is_active' => true,
            ]);
            $portalClientId = $client->id;

            // Send credentials email
            try {
                \Mail::send('emails.client_credentials', [
                    'clientName' => $client->name,
                    'email' => $client->email,
                    'password' => $rawPassword
                ], function($message) use ($client) {
                    $message->to($client->email);
                    $message->subject('Your Client Portal Credentials');
                });
            } catch (\Exception $e) {
                 \Log::error('Failed to send client credentials: ' . $e->getMessage());
            }
        }

        // Calculate total budget from work plan
        $totalBudget = 0.0;

        if (!empty($workPlan)) {
            foreach ($workPlan as $task) {
                if (!empty($task['required_hours'])) {
                    $hours = (float) $task['required_hours'];
                    
                    // Get all assigned user IDs (single or multiple)
                    $allAssignedUserIds = [];
                    if (!empty($task['assigned_user_id'])) {
                        $allAssignedUserIds[] = $task['assigned_user_id'];
                    }
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        $allAssignedUserIds = array_merge($allAssignedUserIds, $task['assigned_user_ids']);
                    }
                    $allAssignedUserIds = array_unique($allAssignedUserIds);
                    
                    // Calculate cost for each assigned user
                    foreach ($allAssignedUserIds as $userId) {
                        $user = User::find($userId);
                        if ($user && $user->per_hour_rate) {
                            $totalBudget += $hours * (float) $user->per_hour_rate;
                        }
                    }
                }
            }

            // Sync project start with first task's start date
            if (!empty($workPlan[0]['start_date'])) {
                $projectStartDate = $workPlan[0]['start_date'];
            }

            // Set project end date to last task's end date (no by-ref ops)
            $lastTask = Arr::last($workPlan);                    // <-- avoids end()
            if (!empty($lastTask['end_date'])) {
                $projectEndDate = $lastTask['end_date'];
            }
        }

        // Margins
        $projectManagerMargin = (float) $request->input('project_manager_margin', 0);
        $riskAllocation       = (float) $request->input('risk_allocation', 0);
        $sellingMargin        = (float) $request->input('selling_margin', 0);

        // Calculate total budget with PM and Risk margins (same logic as frontend)
        // Formula: cost / (1 - margin/100) ensures margin is percentage of final price
        $totalMarginPercentage = $projectManagerMargin + $riskAllocation;
        $totalBudgetWithMargins = $totalBudget;
        
        if ($totalMarginPercentage > 0 && $totalMarginPercentage < 100) {
            $totalBudgetWithMargins = $totalBudget / (1 - $totalMarginPercentage / 100);
        }
        
        // Calculate selling price with selling margin (applied on total budget with margins)
        $sellingPrice = $totalBudgetWithMargins;
        if ($sellingMargin > 0 && $sellingMargin < 100) {
            $sellingPrice = $totalBudgetWithMargins / (1 - $sellingMargin / 100);
        }

        // Determine booking type based on stage
        $projectStage = $request->input('project_stage');
        $oldStage = $request->input('stage');
        $stage = $projectStage ?? $oldStage;
        $bookingType = $this->getBookingTypeFromStage($stage);

        // Prepare project data
        $projectData = [
            'company_id'            => Auth::user()->company_id ?? null,
            'project_manager_id'    => $request->input('project_manager_id', Auth::id()),
            'name'                  => $request->input('name'),
            'country'               => $request->input('country'),
            'start_date'            => $projectStartDate,
            'end_date'              => $projectEndDate,
            'budget'                => $totalBudgetWithMargins,
            'status'                => $request->input('status'),
            'portal_client_id'      => $portalClientId,
        ];
        
        // Save to appropriate column based on which field was used
        if ($projectStage) {
            $projectData['project_stage'] = $projectStage;
            // Also save to stage for backward compatibility (map new values to old if needed)
            $projectData['stage'] = $this->mapProjectStageToOldStage($projectStage);
        } elseif ($oldStage) {
            $projectData['stage'] = $oldStage;
        }

        // Create the project
        $project = Project::create(array_merge($projectData, [
            'work_plan'             => $workPlan,
            'work_plan_notes'       => $request->input('work_plan_notes'),
            'project_manager_margin'=> $projectManagerMargin,
            'risk_allocation'       => $riskAllocation,
            'selling_margin'        => $sellingMargin,
            'selling_price'         => $sellingPrice,
        ]));

        // Create project services based on Work Plan tasks
        // We defer this until after processing the Work Plan to find all unique services used
        $uniqueServiceIds = [];
        
        if (!empty($workPlan)) {
            foreach ($workPlan as $task) {
                if (!empty($task['task_name'])) {
                    $service = Service::where('name', $task['task_name'])
                        ->where('company_id', Auth::user()->company_id)
                        ->first();
                    if ($service) {
                        $uniqueServiceIds[] = $service->id;
                    }
                }
            }
        }
        
        $uniqueServiceIds = array_unique($uniqueServiceIds);
        
        foreach ($uniqueServiceIds as $serviceId) {
            ProjectService::create([
                'project_id' => $project->id,
                'service_id' => $serviceId,
            ]);
        }

        // Create resource allocations
        if (!empty($workPlan)) {
            foreach ($workPlan as $task) {
                if (!empty($task['task_name'])) {
                    $service = Service::where('name', $task['task_name'])->first();
                    if ($service) {
                        // Get all assigned user IDs (single or multiple)
                        $allAssignedUserIds = [];
                        if (!empty($task['assigned_user_id'])) {
                            $allAssignedUserIds[] = $task['assigned_user_id'];
                        }
                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                            $allAssignedUserIds = array_merge($allAssignedUserIds, $task['assigned_user_ids']);
                        }
                        $allAssignedUserIds = array_unique($allAssignedUserIds);
                        
                        $hours = (float) ($task['required_hours'] ?? 0);
                        
                        // Create ResourceAllocation for each assigned user
                        foreach ($allAssignedUserIds as $userId) {
                            $user = User::find($userId);
                            if ($user) {
                                $rate = $user->per_hour_rate ?? 0;

                                ResourceAllocation::create([
                                    'project_id'     => $project->id,
                                    'user_id'        => $userId,
                                    'service_id'     => $service->id,
                                    'booking_type'   => $bookingType,
                                    'allocated_hours'=> $hours,
                                    'start_date'     => $task['start_date'] ?? null,
                                    'end_date'       => $task['end_date'] ?? null,
                                    'cost_per_hour'  => $rate,
                                    'total_cost'     => $hours * $rate,
                                ]);
                            }
                        }
                    }
                }
            }
        }

        // Handle task attachments
        if (!empty($workPlan)) {
            foreach ($workPlan as $taskIndex => $task) {
                // Get attachments for this task from request
                // Format: work_plan[0][attachment][]
                $attachments = $request->file("work_plan.{$taskIndex}.attachment");
                
                if ($attachments && is_array($attachments)) {
                    foreach ($attachments as $file) {
                        if ($file && $file->isValid()) {
                            // Generate unique file name
                            $originalName = $file->getClientOriginalName();
                            $extension = $file->getClientOriginalExtension();
                            $fileName = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
                            
                            // Store file in storage/app/public/project_attachments
                            $filePath = $file->storeAs('project_attachments/' . $project->id, $fileName, 'public');
                            
                            // Save attachment record
                            ProjectTaskAttachment::create([
                                'project_id'     => $project->id,
                                'task_index'     => $taskIndex,
                                'file_name'      => $fileName,
                                'original_name'  => $originalName,
                                'file_path'      => $filePath,
                                'mime_type'      => $file->getMimeType(),
                                'file_size'      => $file->getSize(),
                            ]);
                        }
                    }
                } elseif ($attachments && $attachments->isValid()) {
                    // Handle single file upload (if not array)
                    $originalName = $attachments->getClientOriginalName();
                    $extension = $attachments->getClientOriginalExtension();
                    $fileName = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
                    
                    $filePath = $attachments->storeAs('project_attachments/' . $project->id, $fileName, 'public');
                    
                    ProjectTaskAttachment::create([
                        'project_id'     => $project->id,
                        'task_index'     => $taskIndex,
                        'file_name'      => $fileName,
                        'original_name'  => $originalName,
                        'file_path'      => $filePath,
                        'mime_type'      => $attachments->getMimeType(),
                        'file_size'      => $attachments->getSize(),
                    ]);
                }
            }
        }

        DB::commit();

        // Send email and push notifications for project creation
        try {
            $recipients = $this->getProjectNotificationRecipients($project, false, true, true);
            $subject = "New Project Created: {$project->name}";
            $message = "A new project has been created:\n\n";
            $message .= "Project Name: {$project->name}\n";
            $message .= "Status: {$project->status}\n";
            $message .= "Stage: {$project->stage}\n";
            if ($project->start_date) {
                $message .= "Start Date: {$project->start_date}\n";
            }
            if ($project->end_date) {
                $message .= "End Date: {$project->end_date}\n";
            }
            $message .= "\nPlease review and assign resources as needed.";
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notifications - ensure at least one recipient
            if ($recipients && $recipients->count() > 0) {
                $notification = new ProjectNotification(
                    'project_created',
                    'New Project Created',
                    "A new project '{$project->name}' has been created. Please review and assign resources.",
                    $project,
                    null,
                    route('projects.show', $project),
                    'iconoir:folder',
                    'primary'
                );
                try {
                    Notification::send($recipients, $notification);
                    \Log::info('Project creation notification sent to ' . $recipients->count() . ' recipients');
                } catch (\Exception $notifException) {
                    \Log::error('Failed to send notification: ' . $notifException->getMessage());
                    \Log::error('Notification exception trace: ' . $notifException->getTraceAsString());
                }
            } else {
                // Fallback: Send to current user or project manager if no recipients found
                $fallbackUser = Auth::user();
                if ($project && $project->project_manager_id) {
                    $fallbackUser = User::find($project->project_manager_id) ?? Auth::user();
                }
                
                if ($fallbackUser) {
                    $notification = new ProjectNotification(
                        'project_created',
                        'New Project Created',
                        "A new project '{$project->name}' has been created. Please review and assign resources.",
                        $project,
                        null,
                        route('projects.show', $project),
                        'iconoir:folder',
                        'primary'
                    );
                    try {
                        $fallbackUser->notify($notification);
                        \Log::info('Project creation notification sent to fallback user: ' . $fallbackUser->email);
                    } catch (\Exception $notifException) {
                        \Log::error('Failed to send notification to fallback user: ' . $notifException->getMessage());
                    }
                } else {
                    \Log::warning('No recipients found for project creation notification and no fallback user available');
                }
            }
        } catch (\Exception $e) {
            // Log error but don't fail the project creation
            \Log::error('Failed to send project creation notifications: ' . $e->getMessage());
            \Log::error('Exception trace: ' . $e->getTraceAsString());
        }

        return response()->json([
            'success' => true,
            'message' => 'Project created successfully!',
            'project' => $project->load(['company', 'projectManager', 'workStation'])
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error('Project creation failed: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error creating project: ' . $e->getMessage()
        ], 500);
    }
}

    public function show(Project $project)
    {
        $project->load([
            'company', 
            'projectManager', 
            'originalProjectManager',
            'workStation',
            'projectServices.service', 
            'projectServices.projectServiceEquipments.equipment',
            'resourceAllocations.user',
            'resourceAllocations.service'
        ]);
        
        // Get resource allocations grouped by task
        $resourceAllocations = ResourceAllocation::where('project_id', $project->id)
            ->with(['user', 'service'])
            ->get()
            ->groupBy(function($allocation) {
                return ($allocation->service && $allocation->service->name) ? $allocation->service->name : 'Unknown Service';
            });
        
        // Get available project managers (same company where applicable)
        $projectManagersQuery = User::role('Project Manager');
        if ($project->company_id) {
            $projectManagersQuery->where('company_id', $project->company_id);
        }
        $projectManagers = $projectManagersQuery->orderBy('name')->get();

        // [VISIBILITY CONTROL]
        // 1. Generate a full map of Task Index => Status for dependency checking
        // This allows the frontend to validate predecessors even if the user can't see the task details
        $allTaskStatuses = collect($project->work_plan ?? [])->map(function($task) {
            return $task['status'] ?? 'pending';
        })->all();

        // 2. Filter Work Plan for Standard Users
        // Admins, Partners, and Project Managers see everything
        // Regular users only see tasks assigned to them
        $user = Auth::user();
        $canViewAllTasks = $user->hasRole('admin') || $user->hasRole('Project Manager') || $user->hasRole('Project Manager Head') || $user->hasRole('Resource Manager') || $user->type === 'partner' || $project->project_manager_id === $user->id;

        if (!$canViewAllTasks && !empty($project->work_plan)) {
            $filteredWorkPlan = collect($project->work_plan)->filter(function($task) use ($user) {
                $mainAssignee = $task['assigned_user_id'] ?? null;
                $multiAssignees = $task['assigned_user_ids'] ?? [];
                
                return $mainAssignee == $user->id || in_array($user->id, $multiAssignees);
            })->values()->all();

            // Temporarily replace work_plan on the model instance for the view
            $project->setRelation('work_plan', $filteredWorkPlan); // This might not work as work_plan is an attribute cast to array, not a relation.
            // Better approach: Overwrite the attribute in memory for this request
            $project->work_plan = $filteredWorkPlan;
        }

        return view('resources.projects.show', compact('project', 'resourceAllocations', 'projectManagers', 'allTaskStatuses'));
    }

    /**
     * Reassign project manager (temporary or permanent).
     */
    public function reassignProjectManager(Request $request, Project $project)
    {
        $user = Auth::user();

        // Only allow admin, Project Manager Head, or Project Manager to reassign
        if (
            !$user->hasRole('Project Manager') &&
            !$user->hasRole('Project Manager Head') &&
            !($user->hasRole('admin') && $user->type !== 'partner')
        ) {
            abort(403, 'Unauthorized');
        }

        $data = $request->validate([
            'new_pm_id' => 'required|exists:users,id',
            'mode'      => 'required|in:temporary,permanent',
        ]);

        // Set original PM if not already set
        if (!$project->original_project_manager_id) {
            $project->original_project_manager_id = $project->project_manager_id;
        }

        $oldPmId = $project->project_manager_id;

        if ($data['mode'] === 'permanent') {
            // Permanent shuffle: new PM becomes primary and original
            $project->project_manager_id = $data['new_pm_id'];
            $project->original_project_manager_id = $data['new_pm_id'];
            $project->is_temporary_pm = false;
        } else {
            // Temporary shuffle: new PM active, keep original PM for access
            $project->project_manager_id = $data['new_pm_id'];
            $project->is_temporary_pm = true;
        }

        $project->save();

        // Build recipients: new PM, original PM (if temporary or changed), plus admins/resource managers
        $recipients = collect();

        // New PM
        $newPm = User::find($data['new_pm_id']);
        if ($newPm) {
            $recipients->push($newPm);
        }

        // Old/original PM (keep in loop if temporary or PM changed)
        if ($data['mode'] === 'temporary' || $oldPmId !== $data['new_pm_id']) {
            $originalPmId = $project->original_project_manager_id ?: $oldPmId;
            if ($originalPmId) {
                $originalPm = User::find($originalPmId);
                if ($originalPm) {
                    $recipients->push($originalPm);
                }
            }
        }

        // Add default project notification recipients (admins, resource managers, etc.)
        $defaultRecipients = $this->getProjectNotificationRecipients($project, false, true, true);
        $recipients = $recipients->merge($defaultRecipients)->unique('id');

        // Subject & message
        $modeLabel = $data['mode'] === 'temporary' ? 'Temporary' : 'Permanent';
        $subject = "Project Manager {$modeLabel} Assignment: {$project->name}";

        $messageLines = [];
        $messageLines[] = "{$modeLabel} Project Manager shuffle has been applied.";
        $messageLines[] = "";
        $messageLines[] = "Project: {$project->name}";
        if ($newPm) {
            $messageLines[] = "New Project Manager: {$newPm->name} ({$newPm->email})";
        }
        if (!empty($originalPm)) {
            $messageLines[] = "Original Project Manager: {$originalPm->name} ({$originalPm->email})";
        }
        $messageLines[] = "";
        if ($data['mode'] === 'temporary') {
            $messageLines[] = "Note: The original Project Manager will continue to have full visibility while this temporary assignment is active.";
        } else {
            $messageLines[] = "Note: The new Project Manager is now the primary owner of this project.";
        }
        $message = implode("\n", $messageLines);

        // Send email
        $this->sendProjectEmail($recipients, $subject, $message, $project);

        // Send in-app notification
        $notification = new ProjectNotification(
            'pm_shuffled',
            $subject,
            $message,
            $project,
            null,
            route('projects.show', $project),
            'lucide:user-switch',
            'info'
        );
        Notification::send($recipients, $notification);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Project manager updated successfully.');
    }

    /**
     * Original PM reclaims ownership of the project from a temporary PM.
     */
    public function reclaimProjectManager(Request $request, Project $project)
    {
        $user = Auth::user();

        // Only original PM or admin (non-partner) can reclaim
        $isOriginalPm = $project->original_project_manager_id
            && $project->original_project_manager_id === $user->id;

        $isAdmin = $user->hasRole('admin') && $user->type !== 'partner';

        if (!$isOriginalPm && !$isAdmin) {
            abort(403, 'Unauthorized');
        }

        // Only makes sense if currently in temporary mode and original PM exists
        if (!$project->is_temporary_pm || !$project->original_project_manager_id) {
            return redirect()
                ->route('projects.show', $project->id)
                ->with('info', 'This project is not in a temporary assignment state.');
        }

        $previousPmId = $project->project_manager_id;

        // Reclaim: set current PM back to original, clear temporary flag
        $project->project_manager_id = $project->original_project_manager_id;
        $project->is_temporary_pm = false;
        $project->save();

        $recipients = collect();

        // Original PM (now current)
        $originalPm = User::find($project->original_project_manager_id);
        if ($originalPm) {
            $recipients->push($originalPm);
        }

        // Previous temporary PM
        if ($previousPmId) {
            $tempPm = User::find($previousPmId);
            if ($tempPm) {
                $recipients->push($tempPm);
            }
        }

        // Add default notification recipients (admins/resource managers)
        $defaultRecipients = $this->getProjectNotificationRecipients($project, false, true, true);
        $recipients = $recipients->merge($defaultRecipients)->unique('id');

        $subject = "Project Manager Assignment Reclaimed: {$project->name}";

        $messageLines = [];
        $messageLines[] = "The original Project Manager has reclaimed direct ownership of this project.";
        $messageLines[] = "";
        $messageLines[] = "Project: {$project->name}";
        if (!empty($originalPm)) {
            $messageLines[] = "Current Project Manager: {$originalPm->name} ({$originalPm->email})";
        }
        if (!empty($tempPm)) {
            $messageLines[] = "Previous Temporary Project Manager: {$tempPm->name} ({$tempPm->email})";
        }
        $messageLines[] = "";
        $messageLines[] = "Note: The temporary delegation period has ended and all future coordination should be directed to the original Project Manager.";

        $message = implode("\n", $messageLines);

        // Send email + notification
        $this->sendProjectEmail($recipients, $subject, $message, $project);

        $notification = new ProjectNotification(
            'pm_reclaimed',
            $subject,
            $message,
            $project,
            null,
            route('projects.show', $project),
            'lucide:user-check',
            'info'
        );
        Notification::send($recipients, $notification);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'You have successfully reclaimed ownership of this project.');
    }

    public function edit(Project $project)
    {
        $user = Auth::user();
        
    
        
        // Block editing for Project Manager, Admin, and Resource Manager if completed
        if ($project->status === 'completed') {
            if ($user->hasRole('Project Manager') || $user->hasRole('Resource Manager') || ($user->hasRole('admin') && $user->type !== 'partner')) {
                return redirect()
                    ->route('projects.index')
                    ->with('error', 'You cannot edit a completed project.');
            }
        }
        
        // Get active workstations
        // For planned projects: only show active workstations
        // For in-progress/completed projects: show active + currently assigned (even if inactive)
        $workStations = Site::where('company_id', $user->company_id)
            ->where(function($query) use ($project) {
                $query->where('is_active', true);
                // Include currently assigned workstation even if inactive (only for in-progress/completed projects)
                if ($project->work_station_id && in_array($project->status, ['in_progress', 'completed'])) {
                    $query->orWhere('id', $project->work_station_id);
                }
            })
            ->get();
        
        // Get project managers for the dropdown
        $projectManagers = User::role('Project Manager')
            ->where('company_id', $user->company_id)
            ->orderBy('name')
            ->get();
            
        $countries = Country::active()->orderBy('name')->get();

        // Get ALL services for the company
        $allServices = \App\Models\Service::where('company_id', $user->company_id)
            ->with(['equipments'])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();
        
        // Get Portal Clients (same logic as create)
        $portalClients = PortalClient::where('company_id', $user->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Normalize work_plan to sequential 0-based array so edit form and JS indices match
        $workPlan = $project->work_plan ?? [];
        if (is_array($workPlan) && !empty($workPlan)) {
            $project->work_plan = array_values($workPlan);
        }

        return view('resources.projects.edit', compact('project', 'workStations', 'projectManagers', 'countries', 'allServices', 'portalClients'));
    }

    public function update(Request $request, Project $project)
    {
        $user = Auth::user();

        // Block updating for Project Manager, Admin, and Resource Manager if completed
        if ($project->status === 'completed') {
            if ($user->hasRole('Project Manager') || $user->hasRole('Resource Manager') || ($user->hasRole('admin') && $user->type !== 'partner')) {
                return redirect()
                    ->back()
                    ->with('error', 'You cannot update a completed project.');
            }
        }
        
        $request->validate([
            'name' => 'required|string|max:255',
            'country' => 'nullable|string|max:255',
            'stage' => 'nullable|in:opportunity,quote,negotiation,probability_above_60,close_win',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'parent_service_id' => 'nullable|exists:parent_services,id',
            'selected_services' => 'nullable|array',
            'selected_services.*' => 'exists:services,id',
            'work_plan' => 'nullable|array',
            'work_plan.*' => 'array',
            'work_plan.*.task_name' => 'required_with:work_plan|string|max:255',
            'work_plan.*.job_name' => 'required_with:work_plan|string|max:255',
            'work_plan.*.required_hours' => 'required_with:work_plan|numeric|min:0',
            'work_plan.*.start_date' => 'nullable|date',
            'work_plan.*.end_date' => 'nullable|date',
            'work_plan.*.predecessors' => 'nullable|string|max:255',
            'work_plan.*.outline_level' => 'nullable|integer|min:1',
            'work_plan.*.notes' => 'nullable|string|max:1000',
            'work_plan.*.job_type' => 'required_with:work_plan|in:onsite,remote',
            'work_plan.*.work_station_id' => 'nullable|exists:sites,id',
            'work_plan.*.assigned_user_id' => 'nullable|exists:users,id',
            'work_plan.*.assigned_user_ids' => 'nullable|array',
            'work_plan.*.assigned_user_ids.*' => 'exists:users,id',
            'work_plan.*.equipment_ids' => 'nullable|array',
            'work_plan.*.equipment_ids.*' => 'exists:equipments,id',
            'work_plan_notes' => 'nullable|string|max:2000',
            'project_manager_margin' => 'nullable|numeric|min:0|max:100',
            'risk_allocation' => 'nullable|numeric|min:0|max:100',
            'selling_margin' => 'nullable|numeric|min:0|max:100',
            
            // Client Portal Validation
            'portal_client_id' => 'nullable|exists:portal_clients,id',
            'is_new_client' => 'nullable|boolean',
            'new_client_name' => 'required_if:is_new_client,true|nullable|string|max:255',
            'new_client_email' => 'required_if:is_new_client,true|nullable|email|unique:portal_clients,email',
            'new_client_password' => 'required_if:is_new_client,true|nullable|min:8',
            'new_client_profile' => 'nullable|string|max:1000',
        ]);

        try {
            // Check if authenticated user has project manager role and assign if not already assigned
            $projectManagerId = $project->project_manager_id;
            if (!$projectManagerId && Auth::user()->hasRole('project manager')) {
                $projectManagerId = Auth::user()->id;
            }

            // Get old stage and status before update
            $oldStage = $project->stage;
            $oldStatus = $project->status;
            $oldWorkPlan = $project->work_plan ?? [];
            $newStage = $request->input('stage');
            $newStatus = $request->input('status', $project->status);
            $newStatus = $request->input('status', $project->status);
            $newWorkPlan = $request->work_plan ?? [];

            // Handle Client Portal
            $portalClientId = $request->input('portal_client_id');
            if ($request->has('portal_client_id')) { // Only process if field submitted
                 if ($request->boolean('is_new_client')) {
                    $rawPassword = $request->input('new_client_password');
                    // Handle Profile Image
                    $profileImagePath = null;
                    if ($request->hasFile('new_client_profile_image')) {
                        $file = $request->file('new_client_profile_image');
                        $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
                        $profileImagePath = $file->storeAs('profile_images', $filename, 'public');
                    }

                    $client = PortalClient::create([
                        'company_id' => Auth::user()->company_id ?? null,
                        'name' => $request->input('new_client_name'),
                        'email' => $request->input('new_client_email'),
                        'password' => Hash::make($rawPassword),
                        'profile' => $request->input('new_client_profile'),
                        'profile_image' => $profileImagePath,
                        'is_active' => true,
                    ]);
                    $portalClientId = $client->id;

                    // Send credentials email
                    try {
                        \Mail::send('emails.client_credentials', [
                            'clientName' => $client->name,
                            'email' => $client->email,
                            'password' => $rawPassword
                        ], function($message) use ($client) {
                            $message->to($client->email);
                            $message->subject('Your Client Portal Credentials');
                        });
                    } catch (\Exception $e) {
                         \Log::error('Failed to send client credentials: ' . $e->getMessage());
                    }
                }
            } else {
                // If not submitted (e.g. edit form didn't include it?), keep old
                $portalClientId = $project->portal_client_id;
            }

            $project->update([
                'portal_client_id' => $portalClientId,
                'name' => $request->name,
                'country' => $request->country,
                'stage' => $newStage,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'budget' => $request->budget,
                'project_manager_id' => $projectManagerId,
                'work_plan' => $newWorkPlan,
                'work_plan_notes' => $request->work_plan_notes,
                'project_manager_margin' => $request->project_manager_margin ?? 0,
                'risk_allocation' => $request->risk_allocation ?? 0,
                'selling_margin' => $request->selling_margin ?? 0,
            
            ]);
            
            // Sync Project Services based on the new Work Plan
            // 1. Identify unique service IDs from the new work plan
            $uniqueServiceIds = [];
            
            // [NOTIFICATION LOGIC START]
            // Calculate new assignments and send notifications
            $oldTasks = collect($oldWorkPlan ?? [])->keyBy(function($item, $key) {
                return ($item['task_name'] ?? '') . '-' . ($item['job_name'] ?? '');
            });

            if (!empty($newWorkPlan) && is_array($newWorkPlan)) {
                foreach ($newWorkPlan as $task) {
                    if (!empty($task['task_name'])) {
                        // 1. Sync Services (Existing Logic)
                        $service = Service::where('name', $task['task_name'])
                            ->where('company_id', $user->company_id)
                            ->first();
                            
                        if ($service) {
                            $uniqueServiceIds[] = $service->id;
                        }

                        // 2. Check for New Assignments (New Logic)
                        $taskKey = ($task['task_name'] ?? '') . '-' . ($task['job_name'] ?? '');
                        $oldTask = $oldTasks->get($taskKey);
                        
                        // Collect all currently assigned user IDs for this task
                        $currentAssignees = collect();
                        if (!empty($task['assigned_user_id'])) {
                            $currentAssignees->push($task['assigned_user_id']);
                        }
                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                            $currentAssignees = $currentAssignees->merge($task['assigned_user_ids']);
                        }
                        $currentAssignees = $currentAssignees->unique()->filter();

                        // Collect previously assigned user IDs
                        $previousAssignees = collect();
                        if ($oldTask) {
                            if (!empty($oldTask['assigned_user_id'])) {
                                $previousAssignees->push($oldTask['assigned_user_id']);
                            }
                            if (!empty($oldTask['assigned_user_ids']) && is_array($oldTask['assigned_user_ids'])) {
                                $previousAssignees = $previousAssignees->merge($oldTask['assigned_user_ids']);
                            }
                        }
                        $previousAssignees = $previousAssignees->unique()->filter();

                        // Identify NEWLY assigned users (in current but not in previous)
                        $newlyAssignedIds = $currentAssignees->diff($previousAssignees);

                        foreach ($newlyAssignedIds as $userId) {
                            $assignedUser = User::find($userId);
                            if ($assignedUser && $assignedUser->id !== Auth::id()) { // Don't notify self
                                // Send Notification
                                $subject = "New Task Assignment: {$project->name}";
                                $message = "You have been assigned to a new task.\n\n" .
                                          "Project: {$project->name}\n" .
                                          "Task: {$task['task_name']}\n" .
                                          "Job: {$task['job_name']}\n" .
                                          "Due Date: " . ($task['end_date'] ?? 'Not set');

                                Notification::send($assignedUser, new ProjectNotification(
                                    'task_assigned',
                                    $subject,
                                    $message,
                                    $project,
                                    $task, // Pass task details
                                    route('projects.show', $project->id),
                                    'lucide:clipboard-check',
                                    'info'
                                ));
                            }
                        }
                    }
                }
            }
            // [NOTIFICATION LOGIC END]

            $uniqueServiceIds = array_unique($uniqueServiceIds);

            // 2. Sync ProjectService records (delete missing, create new)
            // Get existing service IDs
            $existingServiceIds = $project->projectServices()->pluck('service_id')->toArray();
            
            // IDs to add
            $servicesToAdd = array_diff($uniqueServiceIds, $existingServiceIds);
            // IDs to remove
            $servicesToRemove = array_diff($existingServiceIds, $uniqueServiceIds);
            
            // Add new
            foreach ($servicesToAdd as $id) {
                ProjectService::create([
                    'project_id' => $project->id,
                    'service_id' => $id
                ]);
            }
            
            // Remove old
            if (!empty($servicesToRemove)) {
                ProjectService::where('project_id', $project->id)
                    ->whereIn('service_id', $servicesToRemove)
                    ->delete();
            }
            
            // If stage changed, update all resource allocations for this project
            if ($oldStage !== $newStage) {
                $newBookingType = $this->getBookingTypeFromStage($newStage);
                ResourceAllocation::where('project_id', $project->id)
                    ->update(['booking_type' => $newBookingType]);
            }

            // [FIX PROJECT REASSIGNMENT GHOSTING]
            // Sync ResourceAllocation records: Remove allocations for users who are no longer in the work plan.
            if (is_array($newWorkPlan)) {
                $activeUserIds = [];
                foreach ($newWorkPlan as $task) {
                    if (!empty($task['assigned_user_id'])) {
                        $activeUserIds[] = $task['assigned_user_id'];
                    }
                    if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                        $activeUserIds = array_merge($activeUserIds, $task['assigned_user_ids']);
                    }
                }
                $activeUserIds = array_unique($activeUserIds);

                // Delete allocations for users NOT in the active list
                if (!empty($activeUserIds)) {
                     ResourceAllocation::where('project_id', $project->id)
                        ->whereNotIn('user_id', $activeUserIds)
                        ->delete();
                } else {
                    // If no users are assigned at all, clear all allocations? 
                    // Be careful not to delete allocations that might be manually created and strictly required.
                    // However, for consistency with work_plan, we should probably clean up.
                    // Let's stick to deleting those that definitely shouldn't be there.
                     ResourceAllocation::where('project_id', $project->id)->delete();
                }
            }

            // Check for newly assigned users and send notifications
            if (is_array($oldWorkPlan) && is_array($newWorkPlan)) {
                foreach ($newWorkPlan as $taskIndex => $newTask) {
                    if (!is_array($newTask)) continue;
                    
                    // Get all assigned user IDs from new task (single or multiple)
                    $newAssignedUserIds = [];
                    if (!empty($newTask['assigned_user_id'])) {
                        $newAssignedUserIds[] = $newTask['assigned_user_id'];
                    }
                    if (!empty($newTask['assigned_user_ids']) && is_array($newTask['assigned_user_ids'])) {
                        $newAssignedUserIds = array_merge($newAssignedUserIds, $newTask['assigned_user_ids']);
                    }
                    $newAssignedUserIds = array_unique($newAssignedUserIds);
                    
                    // Get all assigned user IDs from old task (single or multiple)
                    $oldAssignedUserIds = [];
                    if (!empty($oldWorkPlan[$taskIndex]['assigned_user_id'])) {
                        $oldAssignedUserIds[] = $oldWorkPlan[$taskIndex]['assigned_user_id'];
                    }
                    if (!empty($oldWorkPlan[$taskIndex]['assigned_user_ids']) && is_array($oldWorkPlan[$taskIndex]['assigned_user_ids'])) {
                        $oldAssignedUserIds = array_merge($oldAssignedUserIds, $oldWorkPlan[$taskIndex]['assigned_user_ids']);
                    }
                    $oldAssignedUserIds = array_unique($oldAssignedUserIds);
                    
                    // Find newly assigned users (in new but not in old)
                    $newlyAssignedUserIds = array_diff($newAssignedUserIds, $oldAssignedUserIds);
                    
                    // Send notifications to newly assigned users
                    foreach ($newlyAssignedUserIds as $newAssignedUserId) {
                        $assignedUser = User::find($newAssignedUserId);
                        if ($assignedUser && $assignedUser->email) {
                            $subject = "Task Assigned: {$project->name}";
                            $message = "You have been assigned to a task:\n\n";
                            $message .= "Project: {$project->name}\n";
                            $message .= "Task: " . ($newTask['task_name'] ?? 'N/A') . "\n";
                            if (isset($newTask['start_date'])) {
                                $message .= "Start Date: {$newTask['start_date']}\n";
                            }
                            if (isset($newTask['end_date'])) {
                                $message .= "End Date: {$newTask['end_date']}\n";
                            }
                            if (isset($newTask['required_hours'])) {
                                $message .= "Required Hours: {$newTask['required_hours']}\n";
                            }
                            $message .= "\nPlease review the task details and prepare accordingly.";
                            $this->sendProjectEmail(collect([$assignedUser]), $subject, $message, $project);

                            // Send push notification
                            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
                            $notification = new ProjectNotification(
                                'task_assigned',
                                'Task Assigned',
                                "You have been assigned to task '{$newTask['task_name']}' in project '{$project->name}'.",
                                $project,
                                $newTask,
                                $taskUrl,
                                'iconoir:task-list',
                                'info'
                            );
                            $assignedUser->notify($notification);
                        }
                    }
                }
            }

            // Send email notification if status changed
            if ($oldStatus !== $newStatus && $newStatus) {
                $recipients = $this->getProjectNotificationRecipients($project, true, true, true);
                $subject = "Project Status Updated: {$project->name}";
                $message = "Project status has been updated:\n\n";
                $message .= "Project Name: {$project->name}\n";
                $message .= "Previous Status: {$oldStatus}\n";
                $message .= "New Status: {$newStatus}\n";
                if ($newStage) {
                    $message .= "Stage: {$newStage}\n";
                }
                $this->sendProjectEmail($recipients, $subject, $message, $project);

                // Send push notification
                $notification = new ProjectNotification(
                    'project_status_updated',
                    'Project Status Updated',
                    "Project '{$project->name}' status has been updated from {$oldStatus} to {$newStatus}.",
                    $project,
                    null,
                    route('projects.show', $project),
                    'iconoir:refresh',
                    'info'
                );
                Notification::send($recipients, $notification);
            }

           return redirect()
    ->route('projects.index')
    ->with('success', 'Project updated successfully');


        } catch (\Exception $e) {
            \Log::error('Project update failed: ' . $e->getMessage());
            
        return redirect()
    ->route('projects.index')
    ->with('error', 'Error updating project: ' . $e->getMessage());

        }
    }

    public function destroy(Project $project)
    {
        $user = Auth::user();
        
        // Block deleting close_win projects until they are completed
        if ($project->stage === 'close_win' && $project->status !== 'completed') {
            return redirect()
                ->route('projects.index')
                ->with('error', 'You cannot delete a project in close_win stage.');
        }
        
        try {
            $project->delete();
            
            return redirect()
                ->route('projects.index')
                ->with('success', 'Project deleted successfully');

        } catch (\Exception $e) {
            \Log::error('Project deletion failed: ' . $e->getMessage());
            
            return redirect()
                ->route('projects.index')
                ->with('error', 'Error deleting project: ' . $e->getMessage());
        }
    }

    public function duplicate(Project $project)
    {
        $user = Auth::user();
        
        // Permission check
        if (!$user->hasRole('admin') && !$user->hasRole('Project Manager')) {
             return redirect()->back()->with('error', 'Unauthorized to duplicate projects.');
        }
        
        try {
            // 1. Generate unique project name with incremental copy numbers
            $baseName = $project->name;
            $companyId = $project->company_id;
            $copyNumber = 1;
            
            // Check if this is already a copy (ends with "Copy X" pattern)
            if (preg_match('/^(.+?)\s+Copy\s+(\d+)$/', $baseName, $matches)) {
                $baseName = trim($matches[1]); // Extract original name without "Copy X"
            } elseif (preg_match('/^Copy of\s+(.+)$/', $baseName, $matches)) {
                $baseName = trim($matches[1]); // Extract original name from old "Copy of" format
            }
            
            // Find the highest existing copy number for this project name
            $existingCopies = Project::where('company_id', $companyId)
                ->where(function($query) use ($baseName) {
                    $query->where('name', 'LIKE', $baseName . ' Copy %')
                          ->orWhere('name', 'Copy of ' . $baseName);
                })
                ->get();
            
            foreach ($existingCopies as $copy) {
                if (preg_match('/Copy\s+(\d+)$/', $copy->name, $matches)) {
                    $num = (int)$matches[1];
                    if ($num >= $copyNumber) {
                        $copyNumber = $num + 1;
                    }
                }
            }
            
            // Create new project name
            $newProjectName = $baseName . ' Copy ' . $copyNumber;
            
            // 2. Replicate Project Model
            $newProject = $project->replicate();
            $newProject->name = $newProjectName;
            $newProject->status = 'planned'; // Reset status
            $newProject->stage = 'opportunity'; // Reset stage
            $newProject->start_date = null; 
            $newProject->end_date = null;
            $newProject->created_at = now();
            $newProject->updated_at = now();
            
            // 2. Process Work Plan
            $workPlan = $project->work_plan ?? [];
            $newWorkPlan = [];
            
            if (is_array($workPlan)) {
                foreach ($workPlan as $task) {
                    // Reset task specific fields but keep structure
                    $newTask = $task;
                    $newTask['status'] = 'todo';
                    $newTask['started_at'] = null;
                    $newTask['completed_at'] = null;
                    $newTask['was_delayed'] = false; // Reset delayed flag
                    // Reset dates to force re-planning
                    $newTask['start_date'] = null;
                    $newTask['end_date'] = null;
                    
                    $newWorkPlan[] = $newTask;
                }
            }
            
            $newProject->work_plan = $newWorkPlan;
            $newProject->save();
            
            // 3. Duplicate ProjectServices
            foreach ($project->projectServices as $ps) {
                $newProject->projectServices()->create([
                    'service_id' => $ps->service_id
                ]);
            }
            
            return redirect()->route('projects.index')->with('success', 'Project duplicated successfully as "' . $newProjectName . '". Please set dates and review assignments.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error duplicating project: ' . $e->getMessage());
        }
    }

    /**
     * Mark a project as finished (status -> completed)
     * Can finish projects that are in_progress or in close_win stage
     */
    public function finish(Project $project, Request $request)
    {
        try {
            $user = Auth::user();

            // Allow only Resource Manager, Project Manager, or Admin (non-partner)
            $canFinish = $user->hasRole('Resource Manager') ||
                         $user->hasRole('Project Manager') ||
                         ($user->hasRole('admin') && $user->type !== 'partner');

            if (!$canFinish) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized. Only Resource Managers, Project Managers, or Admins can mark a project as finished.'
                    ], 403);
                }
                return redirect()
                    ->back()
                    ->with('error', 'Unauthorized. Only Resource Managers, Project Managers, or Admins can mark a project as finished.');
            }

            // Project must be in_progress or in close_win stage to be finished
            if ($project->status !== 'in_progress' && $project->stage !== 'close_win') {
                $errorMsg = 'Only projects that are in progress or in Close Win stage can be marked as finished.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg
                    ], 400);
                }
                return redirect()
                    ->back()
                    ->with('error', $errorMsg);
            }

            if ($project->status === 'completed') {
                $infoMsg = 'Project is already marked as completed.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $infoMsg
                    ], 400);
                }
                return redirect()
                    ->back()
                    ->with('info', $infoMsg);
            }

            $oldStatus = $project->status;
            $project->status = 'completed';
            $project->save();

            // Optional: send notification about project completion
            try {
                $recipients = $this->getProjectNotificationRecipients($project, true, true, true);
                $subject = "Project Finished: {$project->name}";
                $message = "Project has been marked as finished:\n\n";
                $message .= "Project Name: {$project->name}\n";
                $message .= "Previous Status: {$oldStatus}\n";
                $message .= "New Status: completed\n";
                $this->sendProjectEmail($recipients, $subject, $message, $project);
            } catch (\Exception $e) {
                \Log::warning('Project finish notification failed: ' . $e->getMessage());
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Project marked as finished successfully.'
                ]);
            }

            return redirect()
                ->back()
                ->with('success', 'Project marked as finished successfully.');

        } catch (\Exception $e) {
            \Log::error('Project finish failed: ' . $e->getMessage());

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error marking project as finished: ' . $e->getMessage()
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error marking project as finished: ' . $e->getMessage());
        }
    }

    public function generateQuote(Project $project, Request $request)
    {
        try {
            // Get exclude_pricing parameter from request (default: false)
            $excludePricing = $request->boolean('exclude_pricing', false);
            
            // Load project with all related data
            $project->load([
                'company', 
                'projectManager', 
                'workStation',
                'projectServices.service',
                'projectServices.projectServiceEquipments.equipment',
                'resourceAllocations.user',
                'resourceAllocations.service'
            ]);

            // Calculate quote details
            $quoteData = $this->calculateQuote($project, $excludePricing);
            
            // Add additional quote information
            $quoteData['project'] = $project;
            $quoteData['generatedAt'] = now();
            $quoteData['validUntil'] = now()->addDays(30); // Quote valid for 30 days
            $quoteData['quoteNumber'] = 'QUO-' . str_pad($project->id, 6, '0', STR_PAD_LEFT) . '-' . now()->format('Y');
            $quoteData['excludePricing'] = $excludePricing;
            
            return response()->json([
                'success' => true,
                'message' => 'Quote generated successfully!',
                'quote' => $quoteData,
                'download_url' => route('projects.quote.download', ['project' => $project->id, 'exclude_pricing' => $excludePricing])
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Quote generation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error generating quote: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadQuote(Project $project, Request $request)
    {
        try {
            // Get exclude_pricing parameter from request (default: false)
            $excludePricing = $request->boolean('exclude_pricing', false);
            
            // Load project with all related data
            $project->load([
                'company', 
                'projectManager', 
                'workStation',
                'projectServices.service',
                'projectServices.projectServiceEquipments.equipment',
                'resourceAllocations.user',
                'resourceAllocations.service'
            ]);

            // Calculate quote details
            $quoteData = $this->calculateQuote($project, $excludePricing);
            
            // Add additional quote information
            $quoteData['project'] = $project;
            $quoteData['generatedAt'] = now();
            $quoteData['validUntil'] = now()->addDays(30);
            $quoteData['quoteNumber'] = 'QUO-' . str_pad($project->id, 6, '0', STR_PAD_LEFT) . '-' . now()->format('Y');
            $quoteData['excludePricing'] = $excludePricing;
            
            // Generate HTML quote that can be printed or saved as PDF
            $html = view('resources.projects.quote', compact('quoteData'))->render();
            
            $filename = $excludePricing ? "quote-no-pricing-{$project->id}.html" : "quote-{$project->id}.html";
            
            return response($html)
                ->header('Content-Type', 'text/html')
                ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
                
        } catch (\Exception $e) {
            \Log::error('Quote download failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error downloading quote: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add a task to project work plan
     */
    public function addWorkPlanTask(Request $request, Project $project)
    {
        $request->validate([
            'task_name' => 'required|string|max:255',
            'duration' => 'required|string|max:50',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'predecessors' => 'nullable|string|max:255',
            'outline_level' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $task = [
                'task_name' => $request->task_name,
                'duration' => $request->duration,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'predecessors' => $request->predecessors,
                'outline_level' => $request->outline_level ?? 1,
                'notes' => $request->notes,
            ];

            $project->addWorkPlanTask($task);
            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Task added to work plan successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error adding task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a task in project work plan
     */
    public function updateWorkPlanTask(Request $request, Project $project, $taskIndex)
    {
        $request->validate([
            'task_name' => 'required|string|max:255',
            'duration' => 'required|string|max:50',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'predecessors' => 'nullable|string|max:255',
            'outline_level' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
            'job_type' => 'required|in:onsite,remote',
            'work_station_id' => 'nullable|exists:sites,id',
            'assigned_user_id' => 'nullable|integer|exists:users,id',
            'equipment_ids' => 'nullable|array',
            'equipment_ids.*' => 'integer|exists:equipment,id',
        ]);

        try {
            $task = [
                'task_name' => $request->task_name,
                'duration' => $request->duration,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'predecessors' => $request->predecessors,
                'outline_level' => $request->outline_level ?? 1,
                'notes' => $request->notes,
                'job_type' => $request->job_type,
                'work_station_id' => $request->work_station_id,
                'assigned_user_ids' => is_array($request->assigned_user_ids) ? $request->assigned_user_ids : ($request->assigned_user_id ? [$request->assigned_user_id] : []),
                'assigned_user_id' => is_array($request->assigned_user_ids) ? ($request->assigned_user_ids[0] ?? null) : $request->assigned_user_id,
                'equipment_ids' => $request->equipment_ids,
                'status' => 'todo', // Reset or force status to todo when re-assigning or updating
            ];

            $project->updateWorkPlanTask($taskIndex, $task);

            // Sync ResourceAllocation for the assigned users
            $assignedUserIds = is_array($request->assigned_user_ids) ? $request->assigned_user_ids : ($request->assigned_user_id ? [$request->assigned_user_id] : []);
            
            if (!empty($assignedUserIds)) {
                // Try to match task name with a service
                $service = \App\Models\Service::where('name', $request->task_name)->first();
                if ($service) {
                    $bookingType = $this->getBookingTypeFromStage($project->status);
                    $hours = (float)($request->required_hours ?? ($project->work_plan[$taskIndex]['required_hours'] ?? 0));

                    foreach ($assignedUserIds as $userId) {
                        $user = \App\Models\User::find($userId);
                        if ($user) {
                            $rate = $user->per_hour_rate ?? 0;
                            
                            \App\Models\ResourceAllocation::updateOrCreate(
                                [
                                    'project_id'   => $project->id,
                                    'user_id'      => $userId,
                                    'service_id'   => $service->id,
                                ],
                                [
                                    'booking_type'   => $bookingType,
                                    'allocated_hours'=> $hours,
                                    'start_date'     => $request->start_date ?? ($project->work_plan[$taskIndex]['start_date'] ?? null),
                                    'end_date'       => $request->end_date ?? ($project->work_plan[$taskIndex]['end_date'] ?? null),
                                    'cost_per_hour'  => $rate,
                                    'total_cost'     => $hours * $rate,
                                ]
                            );
                        }
                    }
                }
            }

            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Task updated successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove a task from project work plan
     */
    public function removeWorkPlanTask(Project $project, $taskIndex)
    {
        try {
            $project->removeWorkPlanTask($taskIndex);
            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Task removed from work plan successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error removing task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get work plan for a project
     */
    public function getWorkPlan(Project $project)
    {
        return response()->json([
            'success' => true,
            'work_plan' => $project->getWorkPlanTasks(),
            'work_plan_notes' => $project->work_plan_notes
        ]);
    }

    private function calculateTotalHours($subServices)
    {
        $totalHours = 0;
        if ($subServices) {
            foreach ($subServices as $serviceSubServices) {
                foreach ($serviceSubServices as $subService) {
                    $totalHours += $subService['hours'] ?? 0;
                }
            }
        }
        return $totalHours;
    }

    private function storeSubService($projectServiceId, $subServiceData)
    {
        // This is a placeholder - you might want to create a separate table for sub services
        // For now, we'll just log it or store it in a JSON field
        \Log::info('Sub service data', [
            'project_service_id' => $projectServiceId,
            'sub_service' => $subServiceData
        ]);
    }

    private function calculateQuote($project, $excludePricing = false)
    {
        $quoteData = [
            'total_hours' => 0,
            'labor_cost' => 0,
            'equipment_costs' => 0,
            'subtotal' => 0,
            'project_manager_margin' => 0,
            'risk_allocation' => 0,
            'total_budget' => 0,
            'selling_margin' => 0,
            'selling_price' => 0,
            'breakdown' => [],
            'work_plan_breakdown' => []
        ];

        // If pricing is excluded, return minimal data
        if ($excludePricing) {
            // Still calculate hours for display purposes
            $workPlan = $project->work_plan ?? [];
            foreach ($workPlan as $task) {
                $hours = (float) ($task['required_hours'] ?? 0);
                $quoteData['total_hours'] += $hours;
            }
            return $quoteData;
        }

        // Calculate from work plan tasks (primary source)
        $workPlan = $project->work_plan ?? [];
        $taskBreakdown = [];
        
        foreach ($workPlan as $taskIndex => $task) {
            $hours = (float) ($task['required_hours'] ?? 0);
            $quoteData['total_hours'] += $hours;
            
            $taskCost = 0;
            $userRate = 0;
            $userName = 'Unassigned';
            
            // Get user rate if assigned
            if (!empty($task['assigned_user_id'])) {
                $user = \App\Models\User::find($task['assigned_user_id']);
                if ($user && $user->per_hour_rate) {
                    $userRate = (float) $user->per_hour_rate;
                    $taskCost = $hours * $userRate;
                    $userName = $user->name;
                }
            }
            
            $quoteData['labor_cost'] += $taskCost;
            
            $taskBreakdown[] = [
                'task_name' => $task['task_name'] ?? 'Unnamed Task',
                'job_name' => $task['job_name'] ?? '',
                'hours' => $hours,
                'user' => $userName,
                'rate' => $userRate,
                'cost' => $taskCost
            ];
        }
        
        $quoteData['work_plan_breakdown'] = $taskBreakdown;

        // Fallback: Calculate from project services if work plan is empty
        if (empty($workPlan) && $project->projectServices->count() > 0) {
            foreach ($project->projectServices as $projectService) {
                $serviceHours = (float) ($projectService->planned_hours ?? 0);
                $quoteData['total_hours'] += $serviceHours;
                
                // Use average rate or project budget if available
                $avgRate = $quoteData['total_hours'] > 0 
                    ? ($quoteData['labor_cost'] / $quoteData['total_hours']) 
                    : 0;
                
                if ($avgRate == 0) {
                    // Try to get rate from resource allocations
                    $allocation = $project->resourceAllocations->first();
                    if ($allocation && $allocation->user && $allocation->user->per_hour_rate) {
                        $avgRate = (float) $allocation->user->per_hour_rate;
                    }
                }
                
                $serviceCost = $serviceHours * $avgRate;
                $quoteData['labor_cost'] += $serviceCost;
                
                $quoteData['breakdown'][] = [
                    'service' => $projectService->service->name ?? 'Unknown Service',
                    'hours' => $serviceHours,
                    'rate' => $avgRate,
                    'cost' => $serviceCost
                ];
            }
        }

        // Use project's actual budget if available, otherwise calculate from labor cost
        $baseCost = $quoteData['labor_cost'] + $quoteData['equipment_costs'];
        
        // Get margins from project
        $projectManagerMargin = (float) ($project->project_manager_margin ?? 0);
        $riskAllocation = (float) ($project->risk_allocation ?? 0);
        $sellingMargin = (float) ($project->selling_margin ?? 0);
        
        $quoteData['project_manager_margin'] = $projectManagerMargin;
        $quoteData['risk_allocation'] = $riskAllocation;
        $quoteData['selling_margin'] = $sellingMargin;
        
        // Calculate total margin percentage
        $totalMarginPercentage = $projectManagerMargin + $riskAllocation;
        
        // Calculate total budget with margins (using proper margin formula)
        if ($totalMarginPercentage > 0 && $totalMarginPercentage < 100) {
            $quoteData['total_budget'] = $baseCost / (1 - $totalMarginPercentage / 100);
        } else {
            $quoteData['total_budget'] = $baseCost;
        }
        
        $quoteData['subtotal'] = $quoteData['total_budget'];
        
        // Calculate selling price with selling margin (using proper margin formula)
        if ($sellingMargin > 0 && $sellingMargin < 100) {
            $quoteData['selling_price'] = $quoteData['total_budget'] / (1 - $sellingMargin / 100);
        } else {
            $quoteData['selling_price'] = $quoteData['total_budget'];
        }
        
        // Use project's stored values if they exist (they should be more accurate)
        if ($project->budget && $project->budget > 0) {
            $quoteData['total_budget'] = (float) $project->budget;
        }
        
        if ($project->selling_price && $project->selling_price > 0) {
            $quoteData['selling_price'] = (float) $project->selling_price;
        }

        return $quoteData;
    }
    /**
     * Helper to check for delayed tasks and update their status
     */
    private function checkAndMarkDelayedTasks(Project $project)
    {
        $workPlan = $project->work_plan ?? [];
        $hasUpdates = false;
        $today = Carbon::now()->startOfDay();
        
        if (!is_array($workPlan)) {
            return;
        }

        foreach ($workPlan as $index => &$task) {
            // Skip if already completed or delayed
            $status = $task['status'] ?? 'todo';
            if ($status === 'completed' || $status === 'delayed') {
                continue;
            }
            
            // Check end date
            if (!empty($task['end_date'])) {
                try {
                    $endDate = Carbon::parse($task['end_date'])->endOfDay();
                    
                    // If end date is in the past (yesterday or before), mark as delayed
                    if ($endDate->lt($today)) {
                        $task['status'] = 'delayed';
                        $hasUpdates = true;
                        
                        // Notify assigned user(s) and PM
                        $assignedUserIds = [];
                        if (!empty($task['assigned_user_id'])) {
                            $assignedUserIds[] = $task['assigned_user_id'];
                        }
                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                            $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                        }
                        $assignedUserIds = array_unique($assignedUserIds);
                        
                        // Add PM
                        if ($project->project_manager_id) {
                            $assignedUserIds[] = $project->project_manager_id;
                        }
                        
                        $recipients = User::whereIn('id', $assignedUserIds)->get();
                        
                        if ($recipients->count() > 0) {
                            $this->sendProjectEmail(
                                $recipients,
                                "Task Delayed: " . ($task['task_name'] ?? 'Unnamed Task'),
                                "The task '{$task['task_name']}' in project '{$project->name}' is now overdue (End Date: {$task['end_date']}) and has been automatically marked as delayed.",
                                $project
                            );
                        }
                    }
                } catch (\Exception $e) {
                    // Ignore date parsing errors
                }
            }
        }
        
        if ($hasUpdates) {
            $project->work_plan = $workPlan;
            $project->save();
        }
    }


    /**
     * Display a specific task from the project's work plan
     */
    public function showTask(Project $project, $taskIndex)
    {
        // Check for delays first
        $this->checkAndMarkDelayedTasks($project);
        $project->refresh(); // Reload to get updated work plan

        $workPlan = $project->work_plan ?? [];
        
        if (!isset($workPlan[$taskIndex])) {
            abort(404, 'Task not found');
        }
        
        $task = $workPlan[$taskIndex];

        // [VISIBILITY CONTROL]
        // Restrict access to authorized users only
        $user = Auth::user();
        $canViewAllTasks = $user->hasRole('admin') || 
                          $user->hasRole('Project Manager') || 
                          $user->hasRole('Resource Manager') || 
                          $user->type === 'partner' || 
                          $project->project_manager_id === $user->id;

        $isAssigned = false;
        if (isset($task['assigned_user_id']) && $task['assigned_user_id'] == $user->id) {
            $isAssigned = true;
        }
        if (isset($task['assigned_user_ids']) && is_array($task['assigned_user_ids']) && in_array($user->id, $task['assigned_user_ids'])) {
            $isAssigned = true;
        }

        if (!$canViewAllTasks && !$isAssigned) {
            abort(403, 'Unauthorized. You are not assigned to this task.');
        }
        
        // Auto-update task status if task has started_at but status is not in_progress
        $taskStatusUpdated = false;
        if (isset($task['started_at']) && ($task['status'] ?? 'todo') !== 'in_progress' && ($task['status'] ?? 'todo') !== 'completed') {
            $task['status'] = 'in_progress';
            $project->updateWorkPlanTask($taskIndex, $task);
            $taskStatusUpdated = true;
        }
        
        // Auto-update project status if task is in_progress but project is not
        $projectStatusUpdated = false;
        if (($task['status'] ?? 'todo') === 'in_progress' && $project->status !== 'in_progress' && $project->status !== 'completed') {
            $project->status = 'in_progress';
            $projectStatusUpdated = true;
        }
        
        // Save if any updates were made
        if ($taskStatusUpdated || $projectStatusUpdated) {
            $project->save();
            // Reload task from updated work plan
            $workPlan = $project->fresh()->work_plan ?? [];
            $task = $workPlan[$taskIndex] ?? $task;
        }
        
        // Load resource allocations for the project
        $resourceAllocations = $project->resourceAllocations()
            ->with(['user', 'service'])
            ->get();
            
        // Group by service name for legacy compatibility in other parts of the view if any
        $groupedAllocations = $resourceAllocations->groupBy('service.name');

        // [VISIBILITY CONTROL]
        // Generate a full map of Task Index => Status for dependency checking
        $allTaskStatuses = collect($project->work_plan ?? [])->map(function($task) {
            return $task['status'] ?? 'pending';
        })->all();
        
        return view('resources.projects.task', compact('project', 'task', 'taskIndex', 'resourceAllocations', 'groupedAllocations', 'allTaskStatuses'));
    }

    /**
     * Bulk import tasks to project work plan
     */
    public function bulkImportTasks(Request $request, Project $project)
    {
        try {
            $request->validate([
                'tasks' => 'required|array|min:1',
                'tasks.*.task_name' => 'required|string|max:255',
                'tasks.*.required_hours' => 'required|numeric|min:0',
                'tasks.*.start_date' => 'required|date',
                'tasks.*.end_date' => 'required|date|after_or_equal:tasks.*.start_date',
                'tasks.*.job_name' => 'nullable|string|max:255',
                'tasks.*.notes' => 'nullable|string',
                'tasks.*.predecessors' => 'nullable|string',
            ]);

            $tasks = $request->input('tasks');
            $currentWorkPlan = $project->work_plan ?? [];
            
            // Process each task
            foreach ($tasks as $taskData) {
                // Generate job name if not provided
                if (empty($taskData['job_name'])) {
                    $taskNumber = count($currentWorkPlan) + 1;
                    $taskData['job_name'] = 'Job-' . str_pad($taskNumber, 3, '0', STR_PAD_LEFT);
                }
                
                // Add task to work plan
                $currentWorkPlan[] = [
                    'task_name' => $taskData['task_name'],
                    'required_hours' => (float) $taskData['required_hours'],
                    'start_date' => $taskData['start_date'],
                    'end_date' => $taskData['end_date'],
                    'job_name' => $taskData['job_name'],
                    'notes' => $taskData['notes'] ?? '',
                    'predecessors' => $taskData['predecessors'] ?? '',
                    'assigned_user_id' => null,
                    'equipment_ids' => [],
                    'user_skills' => [],
                    'external_user_ids' => []
                ];
            }

            // Update project work plan
            $project->update([
                'work_plan' => $currentWorkPlan
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tasks imported successfully',
                'imported_count' => count($tasks),
                'total_tasks' => count($currentWorkPlan)
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to import tasks: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request unavailability for a task
     */
    public function requestUnavailability(Request $request, Project $project, $taskIndex)
    {
        try {
            $request->validate([
                'reason' => 'required|string|max:1000',
                'task_start_date' => 'nullable|date',
                'task_end_date' => 'nullable|date',
            ]);

            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Check if there's already a pending request
            $hasPendingUnavailability = isset($task['unavailability_request']) && ($task['unavailability_request']['status'] ?? null) === 'pending';
            $hasPendingDelay = isset($task['delay_task_request']) && ($task['delay_task_request']['status'] ?? null) === 'pending';
            
            if ($hasPendingUnavailability || $hasPendingDelay) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have a pending request. Please wait for project manager\'s response before submitting a new request.'
                ], 400);
            }

            // Store unavailability request in task data
            $task['unavailability_request'] = [
                'reason' => $request->reason,
                'task_start_date' => $request->task_start_date ?? $task['start_date'] ?? null,
                'task_end_date' => $request->task_end_date ?? $task['end_date'] ?? null,
                'requested_at' => now()->toDateTimeString(),
                'requested_by' => $user->id,
                'status' => 'pending'
            ];

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            // Send email notification for unavailability request
            $recipients = $this->getProjectNotificationRecipients($project, false, true, true);
            $subject = "Unavailability Request: {$project->name}";
            $message = "A resource has submitted an unavailability request:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            $message .= "Requested By: {$user->name}\n";
            $message .= "Reason: " . ($request->reason ?? 'No reason provided') . "\n";
            $message .= "\nPlease review and respond to this request.";
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $notification = new ProjectNotification(
                'unavailability_request',
                'Unavailability Request',
                "{$user->name} has submitted an unavailability request for task '{$task['task_name']}' in project '{$project->name}'.",
                $project,
                $task,
                $taskUrl,
                'iconoir:warning-triangle',
                'warning'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Unavailability request submitted successfully. Project manager will be notified.',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error submitting request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request reschedule for a task
     */
    public function requestReschedule(Request $request, Project $project, $taskIndex)
    {
        try {
            $request->validate([
                'reason' => 'required|string|max:1000',
                'old_start_date' => 'nullable|date',
                'old_end_date' => 'nullable|date',
                'new_start_date' => 'required|date',
                'new_end_date' => 'required|date|after_or_equal:new_start_date',
            ]);

            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Store reschedule request in task data
            $task['reschedule_request'] = [
                'reason' => $request->reason,
                'old_start_date' => $request->old_start_date,
                'old_end_date' => $request->old_end_date,
                'new_start_date' => $request->new_start_date,
                'new_end_date' => $request->new_end_date,
                'requested_at' => now()->toDateTimeString(),
                'requested_by' => $user->id,
                'status' => 'pending'
            ];

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Reschedule request submitted successfully. Project manager will be notified.',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error submitting request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Start a task
     */
    public function startTask(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];

            // [TIMER RESTRICTION] Check if start date is in the future
            if (!empty($task['start_date'])) {
                $startDate = \Carbon\Carbon::parse($task['start_date'])->startOfDay();
                $today = \Carbon\Carbon::now()->startOfDay();
                
                if ($startDate->gt($today)) {
                     return response()->json([
                        'success' => false,
                        'message' => 'Task cannot be started before the start date (' . $startDate->format('M d, Y') . ').'
                    ], 400);
                }
            }
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Check if there's a pending request - user cannot start task with pending request
            $hasPendingUnavailability = isset($task['unavailability_request']) && ($task['unavailability_request']['status'] ?? null) === 'pending';
            $hasPendingDelay = isset($task['delay_task_request']) && ($task['delay_task_request']['status'] ?? null) === 'pending';
            
            if ($hasPendingUnavailability || $hasPendingDelay) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot start the task while you have a pending request. Please wait for project manager\'s response.'
                ], 400);
            }

            // Update task status to in_progress and start time
            $task['status'] = 'in_progress';
            $task['started_at'] = now()->toDateTimeString();
            $task['started_by'] = $user->id;
            
            // Ensure status is consistently set
            if (!isset($task['status']) || $task['status'] !== 'in_progress') {
                $task['status'] = 'in_progress';
            }

            $project->updateWorkPlanTask($taskIndex, $task);
            
            // Update project status to in_progress if it's not already in_progress or completed
            if ($project->status !== 'in_progress' && $project->status !== 'completed') {
                $project->status = 'in_progress';
            }
            
            $project->save();

            // Send email notification for task started
            $recipients = $this->getProjectNotificationRecipients($project, false, true, true);
            $subject = "Task Started: {$task['task_name']} - {$project->name}";
            $message = "A task has been started:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            $message .= "Started By: {$user->name}\n";
            $message .= "Start Time: " . now()->format('Y-m-d H:i:s') . "\n";
            if (isset($task['required_hours'])) {
                $message .= "Required Hours: {$task['required_hours']}\n";
            }
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $notification = new ProjectNotification(
                'task_started',
                'Task Started',
                "Task '{$task['task_name']}' has been started by {$user->name} in project '{$project->name}'.",
                $project,
                $task,
                $taskUrl,
                'iconoir:play',
                'success'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Task started successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error starting task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Complete a task
     */
    public function completeTask(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Check if task is being completed after the end date (delayed completion)
            $wasDelayed = false;
            if (!empty($task['end_date'])) {
                $endDate = \Carbon\Carbon::parse($task['end_date'])->endOfDay();
                $now = now();
                if ($now->gt($endDate)) {
                    $wasDelayed = true;
                }
            }

            // Update task status and completion time
            $task['status'] = 'completed';
            $task['completed_at'] = now()->toDateTimeString();
            $task['completed_by'] = $user->id;
            $task['was_delayed'] = $wasDelayed; // Track if completed late

            // Calculate actual hours if task was started
            if (isset($task['started_at'])) {
                $startTime = \Carbon\Carbon::parse($task['started_at']);
                $endTime = now();
                $actualHours = $startTime->diffInHours($endTime);
                $task['actual_hours'] = $actualHours;
            }

            $project->updateWorkPlanTask($taskIndex, $task);
            
            // Check if all tasks are completed, then mark project as completed
            $workPlan = $project->work_plan ?? [];
            $allTasksCompleted = true;
            foreach ($workPlan as $workTask) {
                if (($workTask['status'] ?? 'todo') !== 'completed') {
                    $allTasksCompleted = false;
                    break;
                }
            }
            
            $projectStatusChanged = false;
            if ($allTasksCompleted && count($workPlan) > 0 && $project->status !== 'completed') {
                $project->status = 'completed';
                $projectStatusChanged = true;
            }
            
            $project->save();

            // Send email notification for task completed
            $recipients = $this->getProjectNotificationRecipients($project, false, true, true);
            $subject = "Task Completed: {$task['task_name']} - {$project->name}";
            $message = "A task has been completed:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            $message .= "Completed By: {$user->name}\n";
            $message .= "Completion Time: " . now()->format('Y-m-d H:i:s') . "\n";
            if (isset($task['actual_hours'])) {
                $message .= "Actual Hours: {$task['actual_hours']}\n";
            }
            if ($projectStatusChanged) {
                $message .= "\n⚠️ All tasks are now completed. Project status has been updated to 'completed'.";
            }
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $notificationMessage = "Task '{$task['task_name']}' has been completed by {$user->name} in project '{$project->name}'.";
            if ($projectStatusChanged) {
                $notificationMessage .= " All tasks are now completed!";
            }
            $notification = new ProjectNotification(
                'task_completed',
                'Task Completed',
                $notificationMessage,
                $project,
                $task,
                $taskUrl,
                'iconoir:check',
                'success'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Task marked as complete',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error completing task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update timer elapsed hours (when timer stops)
     */
    public function updateTimerElapsed(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            $request->validate([
                'elapsed_hours' => 'required|numeric|min:0'
            ]);

            // Update elapsed hours (in hours, convert from milliseconds if needed)
            $elapsedHours = $request->elapsed_hours;
            $currentElapsed = $task['elapsed_hours'] ?? 0;
            
            // Add new elapsed time to existing elapsed time
            $task['elapsed_hours'] = $currentElapsed + $elapsedHours;

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Timer elapsed time updated successfully',
                'task' => $task,
                'total_elapsed_hours' => $task['elapsed_hours']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating timer: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stop a task (pause it)
     */
    public function stopTask(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Update task status back to todo
            $task['status'] = 'todo';
            $task['stopped_at'] = now()->toDateTimeString();
            $task['stopped_by'] = $user->id;

            // Calculate elapsed time
            if (isset($task['started_at'])) {
                $startTime = \Carbon\Carbon::parse($task['started_at']);
                $stopTime = now();
                $elapsedHours = $startTime->diffInHours($stopTime);
                $task['elapsed_hours'] = ($task['elapsed_hours'] ?? 0) + $elapsedHours;
            }

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Task stopped successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error stopping task: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Respond to unavailability request (for Project Managers)
     */
    public function respondToUnavailability(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager or Admin (Project Manager cannot handle unavailability/rescheduling)
            $canRespond = $user->hasRole('Resource Manager') || 
                         ($user->hasRole('admin') && $user->type !== 'partner');
            
            if (!$canRespond) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Resource Managers or Admins can respond to unavailability requests.'
                ], 403);
            }

            $request->validate([
                'response' => 'required|in:approved,rejected'
            ]);

            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            if (!isset($task['unavailability_request']) || ($task['unavailability_request']['status'] ?? null) !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending unavailability request found'
                ], 404);
            }

            // Update request status
            $task['unavailability_request']['status'] = $request->response;
            $task['unavailability_request']['responded_at'] = now()->toDateTimeString();
            $task['unavailability_request']['responded_by'] = $user->id;

            // If approved, remove the assigned user from the task and mark them unavailable on that date
            if ($request->response === 'approved') {
                // Remove user from both single and multiple assignments
                if (isset($task['assigned_user_id']) && $task['assigned_user_id'] == $requestedUserId) {
                    $task['assigned_user_id'] = null;
                }
                if (isset($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                    $task['assigned_user_ids'] = array_values(array_filter($task['assigned_user_ids'], function($id) use ($requestedUserId) {
                        return $id != $requestedUserId;
                    }));
                    if (empty($task['assigned_user_ids'])) {
                        unset($task['assigned_user_ids']);
                    }
                }
                
                // Get the requested user ID
                $requestedUserId = $task['unavailability_request']['requested_by'] ?? null;
                $unavailableDate = $task['unavailability_request']['task_start_date'] ?? $task['start_date'] ?? null;
                
                if ($requestedUserId && $unavailableDate) {
                    try {
                        $unavailableDateObj = \Carbon\Carbon::parse($unavailableDate);
                        
                        // Get task service - try to find service by task name
                        $serviceId = null;
                        if (isset($task['task_name']) && $task['task_name']) {
                            $service = Service::where('name', $task['task_name'])->first();
                            if ($service) {
                                $serviceId = $service->id;
                            }
                        }
                        
                        // If no service found, try to get first service from project
                        if (!$serviceId && $project->projectServices->count() > 0) {
                            $serviceId = $project->projectServices->first()->service_id;
                        }
                        
                        // Create a hard booking for unavailability on that specific date
                        if ($serviceId) {
                            ResourceAllocation::create([
                                'project_id' => $project->id,
                                'user_id' => $requestedUserId,
                                'service_id' => $serviceId,
                                'booking_type' => 'hard',
                                'start_date' => $unavailableDateObj->format('Y-m-d'),
                                'end_date' => $unavailableDateObj->format('Y-m-d'),
                                'allocated_hours' => 0,
                                'cost_per_hour' => 0,
                                'total_cost' => 0,
                            ]);
                        }
                        
                        // Also update weekly availability calendar for that day of week
                        $dayOfWeek = strtolower($unavailableDateObj->format('l'));
                        AvailabilityCalendar::updateOrCreate(
                            [
                                'user_id' => $requestedUserId,
                                'day' => $dayOfWeek
                            ],
                            [
                                'status' => 'unavailable',
                                'reason' => 'Unavailability request approved - ' . ($task['unavailability_request']['reason'] ?? 'No reason provided'),
                                'available_from' => null,
                                'available_to' => null,
                            ]
                        );
                    } catch (\Exception $e) {
                        // Log error but don't fail the request
                        \Log::warning('Failed to mark user unavailable on date: ' . $e->getMessage());
                    }
                }
            }

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            // Send email notification for request response
            $requestedUser = User::find($task['unavailability_request']['requested_by'] ?? null);
            $recipients = collect();
            if ($requestedUser && $requestedUser->email) {
                $recipients->push($requestedUser);
            }
            $recipients = $recipients->merge($this->getProjectNotificationRecipients($project, false, true, true));
            
            $subject = "Unavailability Request " . ucfirst($request->response) . ": {$project->name}";
            $message = "Your unavailability request has been {$request->response}:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            if ($request->response === 'approved') {
                $message .= "You have been removed from this task assignment.\n";
            }
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $responseMessage = $request->response === 'approved' 
                ? "Your unavailability request for task '{$task['task_name']}' has been approved."
                : "Your unavailability request for task '{$task['task_name']}' has been rejected.";
            $notification = new ProjectNotification(
                'request_response',
                'Request ' . ucfirst($request->response),
                $responseMessage,
                $project,
                $task,
                $taskUrl,
                $request->response === 'approved' ? 'iconoir:check' : 'iconoir:close',
                $request->response === 'approved' ? 'success' : 'danger'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Unavailability request ' . $request->response . ' successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error responding to request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request delay for a task
     */
    public function requestDelay(Request $request, Project $project, $taskIndex)
    {
        try {
            $request->validate([
                'reason' => 'required|string|max:1000',
                'new_start_date' => 'required|date',
                'new_end_date' => 'required|date|after_or_equal:new_start_date',
            ]);

            $user = Auth::user();
            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            // Check if user is assigned to this task (support both single and multiple)
            $assignedUserIds = [];
            if (!empty($task['assigned_user_id'])) {
                $assignedUserIds[] = (int)$task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $assignedUserIds = array_merge($assignedUserIds, array_map('intval', $task['assigned_user_ids']));
            }
            $assignedUserIds = array_unique($assignedUserIds);
            
            if (!in_array($user->id, $assignedUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this task'
                ], 403);
            }

            // Check if there's already a pending request
            $hasPendingUnavailability = isset($task['unavailability_request']) && ($task['unavailability_request']['status'] ?? null) === 'pending';
            $hasPendingDelay = isset($task['delay_task_request']) && ($task['delay_task_request']['status'] ?? null) === 'pending';
            
            if ($hasPendingUnavailability || $hasPendingDelay) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have a pending request. Please wait for project manager\'s response before submitting a new request.'
                ], 400);
            }

            // Store delay request in task data
            $task['delay_task_request'] = [
                'reason' => $request->reason,
                'new_start_date' => $request->new_start_date,
                'new_end_date' => $request->new_end_date,
                'requested_at' => now()->toDateTimeString(),
                'requested_by' => $user->id,
                'status' => 'pending'
            ];

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            // Send email notification for delay request
            $recipients = $this->getProjectNotificationRecipients($project, false, true, true);
            $subject = "Task Delay Request: {$project->name}";
            $message = "A resource has requested to delay a task:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            $message .= "Requested By: {$user->name}\n";
            $message .= "Reason: " . ($request->reason ?? 'No reason provided') . "\n";
            $message .= "New Start Date: {$request->new_start_date}\n";
            $message .= "New End Date: {$request->new_end_date}\n";
            $message .= "\nPlease review and respond to this request.";
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $notification = new ProjectNotification(
                'delay_request',
                'Task Delay Request',
                "{$user->name} has requested to delay task '{$task['task_name']}' in project '{$project->name}'.",
                $project,
                $task,
                $taskUrl,
                'iconoir:calendar',
                'warning'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Task delay request submitted successfully. Project manager will be notified.',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error submitting request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Respond to delay request (for Project Managers)
     */
    public function respondToDelay(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager or Admin (Project Manager cannot handle unavailability/rescheduling)
            $canRespond = $user->hasRole('Resource Manager') || 
                         ($user->hasRole('admin') && $user->type !== 'partner');
            
            if (!$canRespond) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Resource Managers or Admins can respond to delay requests.'
                ], 403);
            }

            $request->validate([
                'response' => 'required|in:approved,rejected'
            ]);

            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            if (!isset($task['delay_task_request']) || ($task['delay_task_request']['status'] ?? null) !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending delay request found'
                ], 404);
            }

            // Update request status
            $task['delay_task_request']['status'] = $request->response;
            $task['delay_task_request']['responded_at'] = now()->toDateTimeString();
            $task['delay_task_request']['responded_by'] = $user->id;

            // If approved, update task dates
            if ($request->response === 'approved') {
                $task['start_date'] = $task['delay_task_request']['new_start_date'];
                $task['end_date'] = $task['delay_task_request']['new_end_date'];
            }

            $project->updateWorkPlanTask($taskIndex, $task);
            $project->save();

            // Send email notification for delay request response
            $requestedUser = User::find($task['delay_task_request']['requested_by'] ?? null);
            $recipients = collect();
            if ($requestedUser && $requestedUser->email) {
                $recipients->push($requestedUser);
            }
            $recipients = $recipients->merge($this->getProjectNotificationRecipients($project, false, true, true));
            
            $subject = "Task Delay Request " . ucfirst($request->response) . ": {$project->name}";
            $message = "Your task delay request has been {$request->response}:\n\n";
            $message .= "Project: {$project->name}\n";
            $message .= "Task: " . ($task['task_name'] ?? 'N/A') . "\n";
            if ($request->response === 'approved') {
                $message .= "New Start Date: {$task['start_date']}\n";
                $message .= "New End Date: {$task['end_date']}\n";
            }
            $this->sendProjectEmail($recipients, $subject, $message, $project);

            // Send push notification
            $taskUrl = route('projects.task', ['project' => $project->id, 'taskIndex' => $taskIndex]);
            $responseMessage = $request->response === 'approved' 
                ? "Your delay request for task '{$task['task_name']}' has been approved. New dates: {$task['start_date']} to {$task['end_date']}."
                : "Your delay request for task '{$task['task_name']}' has been rejected.";
            $notification = new ProjectNotification(
                'delay_request_response',
                'Delay Request ' . ucfirst($request->response),
                $responseMessage,
                $project,
                $task,
                $taskUrl,
                $request->response === 'approved' ? 'iconoir:check' : 'iconoir:close',
                $request->response === 'approved' ? 'success' : 'danger'
            );
            Notification::send($recipients, $notification);

            return response()->json([
                'success' => true,
                'message' => 'Task delay request ' . $request->response . ' successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error responding to request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Respond to reschedule request (for Project Managers) - DEPRECATED
     */
    public function respondToReschedule(Request $request, Project $project, $taskIndex)
    {
        try {
            $user = Auth::user();
            
            // Check if user is Resource Manager or Admin (Project Manager cannot handle unavailability/rescheduling)
            $canRespond = $user->hasRole('Resource Manager') || 
                         ($user->hasRole('admin') && $user->type !== 'partner');
            
            if (!$canRespond) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Resource Managers or Admins can respond to reschedule requests.'
                ], 403);
            }

            $request->validate([
                'response' => 'required|in:approved,rejected'
            ]);

            $workPlan = $project->work_plan ?? [];
            
            if (!isset($workPlan[$taskIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Task not found'
                ], 404);
            }

            $task = $workPlan[$taskIndex];
            
            if (!isset($task['reschedule_request']) || ($task['reschedule_request']['status'] ?? null) !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending reschedule request found'
                ], 404);
            }

            // Update request status
            $task['reschedule_request']['status'] = $request->response;
            $task['reschedule_request']['responded_at'] = now()->toDateTimeString();
            $task['reschedule_request']['responded_by'] = $user->id;

            // If approved, update task dates and cascade to subsequent tasks
            if ($request->response === 'approved') {
                $oldEndDate = $task['end_date'] ?? null;
                $newStartDate = $task['reschedule_request']['new_start_date'];
                $newEndDate = $task['reschedule_request']['new_end_date'];
                
                $task['start_date'] = $newStartDate;
                $task['end_date'] = $newEndDate;
                
                $project->updateWorkPlanTask($taskIndex, $task);
                
                // Update subsequent tasks if end date changed
                if ($oldEndDate && $oldEndDate !== $newEndDate) {
                    $this->updateSubsequentTasks($project, $taskIndex, $oldEndDate, $newEndDate);
                }
                
                // Recheck resource availability for affected tasks
                $this->recheckResourceAvailability($project, $taskIndex);
            } else {
                $project->updateWorkPlanTask($taskIndex, $task);
            }

            $project->save();

            return response()->json([
                'success' => true,
                'message' => 'Reschedule request ' . $request->response . ' successfully',
                'task' => $task
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error responding to request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update subsequent tasks when a task is rescheduled
     */
    private function updateSubsequentTasks(Project $project, int $rescheduledTaskIndex, string $oldEndDate, string $newEndDate)
    {
        try {
            $workPlan = $project->work_plan ?? [];
            if (empty($workPlan) || !is_array($workPlan)) {
                return;
            }

            $rescheduledTask = $workPlan[$rescheduledTaskIndex] ?? null;
            if (!$rescheduledTask) {
                return;
            }

            $rescheduledTaskName = $rescheduledTask['task_name'] ?? '';
            $oldEnd = \Carbon\Carbon::parse($oldEndDate);
            $newEnd = \Carbon\Carbon::parse($newEndDate);
            $dateDifference = $oldEnd->diffInDays($newEnd, false); // Positive if moved forward, negative if moved backward

            // Find tasks that depend on the rescheduled task
            foreach ($workPlan as $index => $task) {
                // Skip the rescheduled task itself
                if ($index === $rescheduledTaskIndex) {
                    continue;
                }

                // Check if this task has the rescheduled task as a predecessor
                $predecessors = $task['predecessors'] ?? '';
                $hasDependency = false;

                if (!empty($predecessors)) {
                    // Predecessors can be comma-separated task names or indices
                    $predecessorList = array_map('trim', explode(',', $predecessors));
                    
                    // Check if rescheduled task name is in predecessors
                    if (in_array($rescheduledTaskName, $predecessorList)) {
                        $hasDependency = true;
                    }
                    
                    // Also check if task index is mentioned (if predecessors contain index references)
                    foreach ($predecessorList as $pred) {
                        if (is_numeric($pred) && (int)$pred === $rescheduledTaskIndex) {
                            $hasDependency = true;
                            break;
                        }
                    }
                }

                // If task comes after rescheduled task chronologically, update it
                if (!$hasDependency) {
                    $taskStartDate = $task['start_date'] ?? null;
                    if ($taskStartDate) {
                        try {
                            $taskStart = \Carbon\Carbon::parse($taskStartDate);
                            // If task starts after the old end date, it might need updating
                            if ($taskStart->gte($oldEnd)) {
                                $hasDependency = true;
                            }
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                }

                // Update subsequent task dates
                if ($hasDependency && isset($task['start_date']) && isset($task['end_date'])) {
                    try {
                        $currentStart = \Carbon\Carbon::parse($task['start_date']);
                        $currentEnd = \Carbon\Carbon::parse($task['end_date']);
                        $duration = $currentStart->diffInDays($currentEnd, false);

                        // Calculate new start date (should be at least 1 day after rescheduled task ends)
                        $newStart = $newEnd->copy()->addDay();
                        
                        // If the task was starting after old end date, adjust by the difference
                        if ($currentStart->gte($oldEnd)) {
                            $newStart = $currentStart->copy()->addDays($dateDifference);
                            // Ensure it's at least 1 day after rescheduled task ends
                            if ($newStart->lte($newEnd)) {
                                $newStart = $newEnd->copy()->addDay();
                            }
                        }

                        // Calculate new end date maintaining the same duration
                        $newEndDate = $newStart->copy()->addDays($duration);

                        // Update task dates
                        $task['start_date'] = $newStart->format('Y-m-d');
                        $task['end_date'] = $newEndDate->format('Y-m-d');
                        
                        // Mark task as needing availability recheck
                        $task['availability_recheck_needed'] = true;
                        $task['rescheduled_by_cascade'] = true;
                        $task['cascade_from_task_index'] = $rescheduledTaskIndex;

                        $project->updateWorkPlanTask($index, $task);
                    } catch (\Exception $e) {
                        \Log::warning("Error updating subsequent task dates", [
                            'error' => $e->getMessage(),
                            'task_index' => $index,
                            'project_id' => $project->id
                        ]);
                        continue;
                    }
                }
            }

            $project->save();
        } catch (\Exception $e) {
            \Log::error("Error in updateSubsequentTasks", [
                'error' => $e->getMessage(),
                'project_id' => $project->id,
                'task_index' => $rescheduledTaskIndex
            ]);
        }
    }

    /**
     * Recheck resource availability for affected tasks
     */
    private function recheckResourceAvailability(Project $project, int $rescheduledTaskIndex)
    {
        try {
            $workPlan = $project->work_plan ?? [];
            if (empty($workPlan) || !is_array($workPlan)) {
                return;
            }

            $unavailableTasks = [];

            // Check availability for the rescheduled task
            $rescheduledTask = $workPlan[$rescheduledTaskIndex] ?? null;
            if ($rescheduledTask) {
                $availability = $this->checkSingleTaskAvailability($project, $rescheduledTaskIndex, $rescheduledTask);
                if (!$availability['is_available']) {
                    $unavailableTasks[] = [
                        'task_index' => $rescheduledTaskIndex,
                        'task_name' => $rescheduledTask['task_name'] ?? 'Unknown',
                        'reason' => $availability['reason'] ?? 'Resource unavailable'
                    ];
                }
            }

            // Check availability for all subsequent tasks
            foreach ($workPlan as $index => $task) {
                if ($index === $rescheduledTaskIndex) {
                    continue;
                }

                // Check if this task needs recheck (marked by cascade update)
                if (isset($task['availability_recheck_needed']) && $task['availability_recheck_needed']) {
                    $availability = $this->checkSingleTaskAvailability($project, $index, $task);
                    if (!$availability['is_available']) {
                        $unavailableTasks[] = [
                            'task_index' => $index,
                            'task_name' => $task['task_name'] ?? 'Unknown',
                            'reason' => $availability['reason'] ?? 'Resource unavailable'
                        ];
                    }
                    
                    // Remove the recheck flag
                    unset($task['availability_recheck_needed']);
                    $project->updateWorkPlanTask($index, $task);
                }
            }

            // Log unavailable tasks if any
            if (!empty($unavailableTasks)) {
                \Log::warning("Resource availability issues after reschedule", [
                    'project_id' => $project->id,
                    'rescheduled_task_index' => $rescheduledTaskIndex,
                    'unavailable_tasks' => $unavailableTasks
                ]);
            }

            $project->save();
        } catch (\Exception $e) {
            \Log::error("Error in recheckResourceAvailability", [
                'error' => $e->getMessage(),
                'project_id' => $project->id,
                'task_index' => $rescheduledTaskIndex
            ]);
        }
    }

    /**
     * Check availability for a single task
     */
    private function checkSingleTaskAvailability(Project $project, int $taskIndex, array $task): array
    {
        // Get all assigned user IDs (single or multiple)
        $assignedUserIds = [];
        if (!empty($task['assigned_user_id'])) {
            $assignedUserIds[] = $task['assigned_user_id'];
        }
        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
            $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
        }
        $assignedUserIds = array_unique($assignedUserIds);
        
        $taskStartDate = $task['start_date'] ?? null;
        $taskEndDate = $task['end_date'] ?? null;

        if (empty($assignedUserIds) || !$taskStartDate) {
            return [
                'is_available' => false,
                'reason' => 'Task does not have assigned user(s) or start date'
            ];
        }

        try {
            $startDate = \Carbon\Carbon::parse($taskStartDate);
            $endDate = $taskEndDate ? \Carbon\Carbon::parse($taskEndDate) : $startDate->copy();
            $dayOfWeek = strtolower($startDate->format('l'));

            // Check availability for each assigned user
            // Task is available if at least one user is available
            $allUsersUnavailable = true;
            $unavailableReasons = [];

            foreach ($assignedUserIds as $assignedUserId) {
                $userHasConflict = false;
                $userReason = '';

                // Check work plan conflicts
                $hasWorkPlanConflict = false;
                $conflictingProjectName = null;

                $confirmedInProgressProjects = Project::where('is_confirmed', 1)
                    ->where('status', 'in_progress')
                    ->where('id', '!=', $project->id)
                    ->whereNotNull('work_plan')
                    ->select('id', 'name', 'work_plan')
                    ->get();

                foreach ($confirmedInProgressProjects as $otherProject) {
                    $otherWorkPlan = $otherProject->work_plan ?? [];
                    if (is_array($otherWorkPlan)) {
                        foreach ($otherWorkPlan as $otherTask) {
                            if (!is_array($otherTask)) {
                                continue;
                            }

                            // Get other task's assigned user IDs (single or multiple)
                            $otherTaskUserIds = [];
                            if (!empty($otherTask['assigned_user_id'])) {
                                $otherTaskUserIds[] = $otherTask['assigned_user_id'];
                            }
                            if (!empty($otherTask['assigned_user_ids']) && is_array($otherTask['assigned_user_ids'])) {
                                $otherTaskUserIds = array_merge($otherTaskUserIds, $otherTask['assigned_user_ids']);
                            }
                            
                            $otherTaskStartDate = $otherTask['start_date'] ?? null;
                            $otherTaskEndDate = $otherTask['end_date'] ?? null;
                            $otherTaskStatus = $otherTask['status'] ?? 'todo';

                            if (in_array($assignedUserId, $otherTaskUserIds) && $otherTaskStatus !== 'completed') {
                                if ($otherTaskStartDate && $otherTaskEndDate) {
                                    try {
                                        $otherStart = \Carbon\Carbon::parse($otherTaskStartDate);
                                        $otherEnd = \Carbon\Carbon::parse($otherTaskEndDate);

                                        if ($startDate->format('Y-m-d') <= $otherEnd->format('Y-m-d') &&
                                            $endDate->format('Y-m-d') >= $otherStart->format('Y-m-d')) {
                                            $hasWorkPlanConflict = true;
                                            $conflictingProjectName = $otherProject->name ?? 'Unknown Project';
                                            break 2;
                                        }
                                    } catch (\Exception $e) {
                                        continue;
                                    }
                                }
                            }
                        }
                    }
                }

                // Check ResourceAllocation conflicts
                $hasAllocationConflict = ResourceAllocation::join('projects', 'resource_allocations.project_id', '=', 'projects.id')
                    ->where('resource_allocations.user_id', $assignedUserId)
                    ->where(function($query) {
                        $query->where('projects.is_confirmed', 1)
                              ->orWhere('projects.status', 'in_progress');
                    })
                    ->where('resource_allocations.booking_type', 'hard')
                    ->where('resource_allocations.project_id', '!=', $project->id)
                    ->whereNotNull('resource_allocations.start_date')
                    ->whereNotNull('resource_allocations.end_date')
                    ->where(function($query) use ($startDate, $endDate) {
                        $query->where(function($q) use ($startDate, $endDate) {
                            $q->where('resource_allocations.end_date', '>=', $startDate->format('Y-m-d'))
                              ->where('resource_allocations.start_date', '<=', $endDate->format('Y-m-d'));
                        });
                    })
                    ->exists();

                // Check calendar availability
                $availabilityCalendar = \App\Models\AvailabilityCalendar::where('user_id', $assignedUserId)
                    ->where('day', $dayOfWeek)
                    ->first();

                $isUnavailableOnDay = false;
                if ($availabilityCalendar) {
                    if (in_array($availabilityCalendar->status, ['unavailable', 'booked', 'holiday'])) {
                        $isUnavailableOnDay = true;
                    }
                }

                $userIsAvailable = !($hasAllocationConflict || $hasWorkPlanConflict || $isUnavailableOnDay);
                
                if ($userIsAvailable) {
                    $allUsersUnavailable = false;
                    break; // At least one user is available, task is available
                } else {
                    // Track reasons for this user
                    if ($hasWorkPlanConflict && $conflictingProjectName) {
                        $userReason = "User already assigned in project: {$conflictingProjectName}";
                    } elseif ($hasAllocationConflict) {
                        $userReason = 'User already allocated on this day';
                    } else {
                        $userReason = 'User unavailable on this day (calendar)';
                    }
                    $unavailableReasons[] = $userReason;
                }
            }

            $isAvailable = !$allUsersUnavailable;
            $reason = $allUsersUnavailable ? implode('; ', array_unique($unavailableReasons)) : '';

            return [
                'is_available' => $isAvailable,
                'reason' => $reason
            ];
        } catch (\Exception $e) {
            return [
                'is_available' => false,
                'reason' => 'Error checking availability: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get booking type based on project stage
     * First 3 stages (opportunity, quote, negotiation) = soft booking
     * Last 2 stages (probability_above_60, close_win) = hard booking
     */
    private function getBookingTypeFromStage($stage)
    {
        // Soft booking stages (old and new values)
        $softBookingStages = [
            'opportunity', 
            'quote', 
            'negotiation',
            'proposal_sent',
            'under_negotiation'
        ];
        
        // Hard booking stages (old and new values)
        $hardBookingStages = [
            'probability_above_60', 
            'close_win',
            'high_probability',
            'won'
        ];
        
        if (in_array($stage, $softBookingStages)) {
            return 'soft';
        } elseif (in_array($stage, $hardBookingStages)) {
            return 'hard';
        }
        
        // Default to soft if stage is null or unknown
        return 'soft';
    }

    /**
     * Map new project_stage values to old stage values for backward compatibility
     */
    private function mapProjectStageToOldStage($projectStage)
    {
        $mapping = [
            'opportunity' => 'opportunity',
            'proposal_sent' => 'quote', // Map to closest old value
            'under_negotiation' => 'negotiation',
            'high_probability' => 'probability_above_60',
            'won' => 'close_win',
        ];
        
        return $mapping[$projectStage] ?? 'opportunity';
    }

    /**
     * Send email notification to users
     */
    private function sendProjectEmail($recipients, $subject, $message, $project = null)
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

            // Apply email settings for project's company
            $companyId = $project ? $project->company_id : Auth::user()->company_id;
            if ($companyId) {
                MailSettingsHelper::applyByCompanyId($companyId);
            }

            // Use the generic notification email template.
            // EmailTemplate::getByName() inside EmailTemplateService will automatically
            // pick a company-specific template first and fall back to the global template.
            $company = null;
            if ($project && $project->company) {
                $company = $project->company;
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
            \Log::error('Email notification error: ' . $e->getMessage());
        }
    }

    /**
     * Get recipients for project notifications
     */
    private function getProjectNotificationRecipients($project, $includeAssignedUsers = false, $includeAdmins = true, $includeResourceManagers = true)
    {
        $recipients = collect();

        // Add assigned users if requested
        if ($includeAssignedUsers && $project) {
            $workPlan = $project->work_plan ?? [];
            if (is_array($workPlan)) {
                foreach ($workPlan as $task) {
                    if (isset($task['assigned_user_id']) && $task['assigned_user_id']) {
                        $user = User::find($task['assigned_user_id']);
                        if ($user && $user->email) {
                            $recipients->push($user);
                        }
                    }
                }
            }
        }

        // Add admins (only from project's company)
        if ($includeAdmins && $project && $project->company_id) {
            $admins = User::whereHas('roles', function($q) {
                $q->where('name', 'admin');
            })->where('company_id', $project->company_id)
              ->where('type', '!=', 'partner')
              ->get();
            $recipients = $recipients->merge($admins);
        }

        // Add resource managers (project's company)
        if ($includeResourceManagers && $project && $project->company_id) {
            $resourceManagers = User::whereHas('roles', function($q) {
                $q->where('name', 'Resource Manager');
            })->where('company_id', $project->company_id)
              ->get();
            $recipients = $recipients->merge($resourceManagers);
        }

        // Add project manager
        if ($project && $project->projectManager && $project->projectManager->email) {
            $recipients->push($project->projectManager);
        }

        return $recipients->unique('id');
    }

    /**
     * Check if all Resource Managers with assigned resources have confirmed
     */
    private function checkAllResourceManagersConfirmed(Project $project): bool
    {
        $workPlan = $project->work_plan ?? [];
        if (empty($workPlan) || !is_array($workPlan)) {
            return false;
        }

        // Get all assigned user IDs from work plan
        $allAssignedUserIds = [];
        foreach ($workPlan as $task) {
            if (!is_array($task)) continue;
            
            if (!empty($task['assigned_user_id'])) {
                $allAssignedUserIds[] = $task['assigned_user_id'];
            }
            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                $allAssignedUserIds = array_merge($allAssignedUserIds, $task['assigned_user_ids']);
            }
        }
        $allAssignedUserIds = array_unique($allAssignedUserIds);
        
        if (empty($allAssignedUserIds)) {
            return false; // No resources assigned
        }

        // Get all Resource Managers who have teams with these users
        $relevantRMs = [];
        $allTeams = \App\Models\Team::whereNotNull('resource_manager_id')->get();
        
        foreach ($allTeams as $team) {
            $teamUserIds = $team->users->pluck('id')->toArray();
            // Check if any team user is assigned to this project
            if (!empty(array_intersect($teamUserIds, $allAssignedUserIds))) {
                if (!in_array($team->resource_manager_id, $relevantRMs)) {
                    $relevantRMs[] = $team->resource_manager_id;
                }
            }
        }

        if (empty($relevantRMs)) {
            return false; // No Resource Managers found
        }

        // Check if all relevant RMs have confirmed
        $confirmedRMs = $project->confirmed_resource_managers ?? [];
        foreach ($relevantRMs as $rmId) {
            if (!in_array($rmId, $confirmedRMs)) {
                return false; // At least one RM hasn't confirmed
            }
        }

        return true; // All RMs have confirmed
    }
}