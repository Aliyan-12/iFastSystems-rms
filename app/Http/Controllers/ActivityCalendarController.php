<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ResourceAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityCalendarController extends Controller
{
    public function index()
    {
        return view('resources.activity-calendar');
    }

    public function getTasks(Request $request)
    {
        $user = Auth::user();
        $start = $request->input('start');
        $end = $request->input('end');
        
        $events = [];
        
        // Get user's role
        $roleName = strtolower($user->roles->first()?->name ?? '');
        
        // Check if user belongs to a partner company
        $isPartnerCompany = false;
        $companyUserIds = [];
        if ($user->company_id) {
            $isPartnerCompany = \App\Models\User::where('company_id', $user->company_id)
                ->where('type', 'partner')
                ->exists();
        }
        
        // Query projects based on role
        $query = Project::with(['company', 'projectManager']);
        
        // Filter by company if user has company_id (but not for partner company)
        if ($user->company_id && !$isPartnerCompany) {
            $query->where('company_id', $user->company_id);
        }
        
        // Partner company users (type='partner' OR belongs to partner company): Show only projects where their company's resources are collaborating
        if ($user->type === 'partner' || $isPartnerCompany) {
            // Get all users from partner's company
            $companyUserIds = [];
            
            if ($user->company_id) {
                // Get users directly from the same company
                $companyUserIds = \App\Models\User::where('company_id', $user->company_id)
                    ->pluck('id')
                    ->toArray();
                
                // Also get users from teams belonging to this company
                $teamUserIds = \Illuminate\Support\Facades\DB::table('team_user')
                    ->join('teams', 'team_user.team_id', '=', 'teams.id')
                    ->where('teams.company_id', $user->company_id)
                    ->pluck('team_user.user_id')
                    ->toArray();
                
                $companyUserIds = array_unique(array_merge($companyUserIds, $teamUserIds));
            }
            
            if (!empty($companyUserIds)) {
                // Get project IDs where any of these company users have resource allocations
                $projectIdsFromAllocations = ResourceAllocation::whereIn('user_id', $companyUserIds)
                    ->where('booking_type', 'hard')
                    ->pluck('project_id')
                    ->unique()
                    ->toArray();
                
                // Also check work_plan JSON for assigned_user_id from company users (only non-null assignments)
                $projectIdsFromWorkPlan = [];
                $allProjects = Project::whereNotNull('work_plan')->get();
                foreach ($allProjects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan)) {
                        foreach ($workPlan as $task) {
                            if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== null && in_array($task['assigned_user_id'], $companyUserIds)) {
                                $projectIdsFromWorkPlan[] = $project->id;
                                break;
                            }
                        }
                    }
                }
                $projectIdsFromWorkPlan = array_unique($projectIdsFromWorkPlan);
                
                $allProjectIds = array_unique(array_merge($projectIdsFromAllocations, $projectIdsFromWorkPlan));
                
                if (!empty($allProjectIds)) {
                    $query->whereIn('id', $allProjectIds)
                          ->whereIn('status', ['in_progress', 'completed']);
                } else {
                    $query->where('id', 0); // Return empty result
                }
            } else {
                $query->where('id', 0); // Return empty result
            }
        }
        
        // Role-based filtering
        // Admin: Show all projects (no extra filter) - but only if not partner admin
        if ($user->hasRole('admin') && $user->type !== 'partner') {
            // No additional filtering here (stage filter applied globally below)
        }
        // Resource Manager: use global close_win stage filter (no extra status filter)
        elseif ($roleName === 'resource manager') {
            // No additional filtering (stage filter applied globally below)
        }
        // Team (Resources): Show only projects where they are assigned
        elseif ($roleName === 'team' && $user->type !== 'partner' && !$isPartnerCompany) {
            // Get project IDs where user has ResourceAllocations (only hard bookings)
            $projectIdsFromAllocations = ResourceAllocation::where('user_id', $user->id)
                ->where('booking_type', 'hard')
                ->pluck('project_id')
                ->unique()
                ->toArray();
            
            $query->where(function($q) use ($user, $projectIdsFromAllocations) {
                // Filter by status: in_progress or completed
                $q->whereIn('status', ['in_progress', 'completed']);
                
                // Also check if user has ResourceAllocations for this project
                if (!empty($projectIdsFromAllocations)) {
                    $q->where(function($subQ) use ($projectIdsFromAllocations) {
                        $subQ->whereIn('id', $projectIdsFromAllocations);
                    });
                }
                
                // Also check work_plan JSON for assigned_user_id (only non-null assignments)
                $projectsWithAssignment = [];
                $allProjects = Project::whereNotNull('work_plan')->get();
                foreach ($allProjects as $project) {
                    $workPlan = $project->work_plan ?? [];
                    if (is_array($workPlan)) {
                        foreach ($workPlan as $task) {
                            if (isset($task['assigned_user_id']) && $task['assigned_user_id'] !== null && $task['assigned_user_id'] == $user->id) {
                                $projectsWithAssignment[] = $project->id;
                                break;
                            }
                        }
                    }
                }
                
                if (!empty($projectsWithAssignment)) {
                    $q->orWhere(function($subQ) use ($projectsWithAssignment) {
                        $subQ->whereIn('id', $projectsWithAssignment);
                    });
                }
            });
        }
        // Project Manager: Show all projects (no additional filtering beyond company filter)
        
        // Global filter: show only projects in Close Win stage in Activity Calendar
        $query->where('stage', 'close_win');

        $projects = $query->get();
        
        foreach ($projects as $project) {
            $workPlan = $project->work_plan ?? [];
            
            // Ensure work_plan is an array
            if (!is_array($workPlan)) {
                continue;
            }
            
            foreach ($workPlan as $index => $task) {
                // Ensure task is an array
                if (!is_array($task)) {
                    continue;
                }
                
                // Check if task is assigned to current user (for Team role and Partner company users)
                // For Resource Manager, Admin, and Project Manager, show all tasks
                $shouldInclude = true;
                if ($roleName === 'team' || $user->type === 'partner' || $isPartnerCompany) {
                    $assignedUserId = $task['assigned_user_id'] ?? null;
                    // For team role, check if assigned to current user
                    if ($roleName === 'team' && !$isPartnerCompany) {
                        $shouldInclude = ($assignedUserId == $user->id);
                    }
                    // For partner company users, check if assigned to any user from their company
                    elseif ($user->type === 'partner' || $isPartnerCompany) {
                        if (!empty($companyUserIds)) {
                            $shouldInclude = ($assignedUserId !== null && in_array($assignedUserId, $companyUserIds));
                        } else {
                            $shouldInclude = false;
                        }
                    }
                }
                
                if (!$shouldInclude) {
                    continue;
                }
                
                // Get task dates - handle both string and date formats
                $startDate = $task['start_date'] ?? null;
                $endDate = $task['end_date'] ?? null;
                
                // Skip if no dates
                if (!$startDate || !$endDate) {
                    continue;
                }
                
                // Convert to DateTime objects
                try {
                    $start = new \DateTime($startDate);
                    $end = new \DateTime($endDate);
                    
                    // Ensure end date is after start date
                    if ($end < $start) {
                        continue;
                    }
                    
                    // Calculate all days the task spans
                    $endInclusive = clone $end;
                    $endInclusive->modify('+1 day'); // For date range calculation
                    $interval = new \DateInterval('P1D');
                    $dateRange = new \DatePeriod($start, $interval, $endInclusive);
                    
                    $taskName = $task['task_name'] ?? 'Unnamed Task';
                    $projectName = $project->name ?? 'Unknown Project';
                    
                    // Store task date range for highlighting
                    $taskStartDate = $start->format('Y-m-d');
                    $taskEndDate = $end->format('Y-m-d');
                    
                    foreach ($dateRange as $date) {
                        // Check if date falls within requested range
                        $dateStr = $date->format('Y-m-d');
                        
                        // FullCalendar v1.6.4 accepts date strings in YYYY-MM-DD format
                        $events[] = [
                            'id' => $project->id . '_' . $index . '_' . $dateStr,
                            'title' => $taskName . ' - ' . $projectName,
                            'start' => $dateStr, // YYYY-MM-DD format
                            'allDay' => true,
                            'url' => route('projects.show', $project->id),
                            'className' => $this->getTaskClassName($task, $project),
                            'description' => $task['notes'] ?? '',
                            'project_name' => $projectName,
                            'job_name' => $task['job_name'] ?? '',
                            'task_name' => $taskName,
                            'task_start_date' => $taskStartDate, // Full task range start
                            'task_end_date' => $taskEndDate,     // Full task range end
                            'task_id' => $project->id . '_' . $index, // Unique task identifier
                        ];
                    }
                } catch (\Exception $e) {
                    // Skip invalid dates
                    \Log::warning('Invalid date in work plan task', [
                        'project_id' => $project->id,
                        'task_index' => $index,
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }
        }
        
        // Log events data for debugging
        \Log::info('Activity Calendar Events', [
            'user_id' => $user->id,
            'user_role' => $roleName,
            'events_count' => count($events),
            'events' => $events,
            'date_range' => [
                'start' => $start,
                'end' => $end
            ]
        ]);
        
        return response()->json($events);
    }
    
    private function getTaskClassName($task, $project)
    {
        $classes = [];
        
        // All tasks use task-assigned class (both assigned and unassigned)
        $classes[] = 'task-assigned';
        
        // Check project status
        $status = $project->status ?? 'planned';
        switch ($status) {
            case 'in_progress':
                $classes[] = 'task-in-progress';
                break;
            case 'completed':
                $classes[] = 'task-completed';
                break;
            default:
                $classes[] = 'task-planned';
        }
        
        return implode(' ', $classes);
    }
}

