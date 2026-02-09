<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Company;
use App\Models\Skill;
use App\Models\ResourceAllocation;
use App\Models\AvailabilityCalendar;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class UserController extends Controller
{
    public function getUsersWithSkills(Request $request)
    {
        try {
            $serviceId = $request->input('service_id');
            $equipmentIds = $request->input('equipment_ids', []);
            $userType = $request->input('user_type', 'internal'); // internal or external
            $workstationCountry = $request->input('workstation_country');
            $workstationCity = $request->input('workstation_city');
            $jobType = $request->input('job_type', 'remote'); // onsite or remote
            $taskStartDate = $request->input('task_start_date'); // Task start date for availability check
            $currentProjectId = $request->input('current_project_id'); // Current project ID (for edit mode, null for create)
            $assignedUserId = $request->input('assigned_user_id'); // Already assigned user ID (to include even if deactivated)

            if (!$serviceId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service ID is required'
                ], 400);
            }
            
            // Get users based on type
            if ($userType === 'internal') {
                // Internal users from the same company
                // Include deactivated user if they are already assigned to this task
                $query = User::where('company_id', Auth::user()->company_id);
                
                if ($assignedUserId) {
                    // Include assigned user even if deactivated, and all active users
                    $query->where(function($q) use ($assignedUserId) {
                        $q->where('is_active', true)
                          ->orWhere('id', $assignedUserId);
                    });
                } else {
                    // Only active users for new assignments
                    $query->where('is_active', true);
                }
            } elseif ($userType === 'nearby') {
                // Nearby resources: All users (Internal + External) filtered by location
                // Logic: 
                // 1. Find users in the same City/Country as workstation
                // 2. Sort by Rate (Price) ASC
                
                $query = User::where('is_active', true);
                
                // If workstation location is provided
                if ($workstationCity || $workstationCountry) {
                    $query->where(function($q) use ($workstationCity, $workstationCountry) {
                        if ($workstationCity) {
                            $q->where('city', $workstationCity);
                        }
                        if ($workstationCountry) {
                            $q->orWhere('country', $workstationCountry);
                        }
                    });
                }
                
                // Sort by Price (Low to High)
                $query->orderBy('per_hour_rate', 'asc');
            } else {
                // External users from partner companies
                \Log::info("Fetching external users for service_id: {$serviceId}, equipment_ids: " . json_encode($equipmentIds));

                // Get all partner companies (users with type = 'partner') that are active
                $partnerCompanies = User::where('type', 'partner')
                    ->where('is_active', true)
                    ->whereNotNull('company_id')
                    ->pluck('company_id')
                    ->unique();

                \Log::info("Found partner company IDs: " . json_encode($partnerCompanies->toArray()));

                if ($partnerCompanies->isEmpty()) {
                    \Log::info("No partner companies found");
                    return response()->json([
                        'success' => true,
                        'users' => [],
                        'debug' => [
                            'service_id' => $serviceId,
                            'equipment_ids' => $equipmentIds,
                            'user_type' => $userType,
                            'message' => 'No partner companies found'
                        ]
                    ]);
                }

                // Filter partner companies to only include active companies
                $activePartnerCompanies = \App\Models\Company::whereIn('id', $partnerCompanies)
                    ->where('is_active', true)
                    ->pluck('id')
                    ->toArray();

                \Log::info("Found active partner company IDs: " . json_encode($activePartnerCompanies));

                // If assigned user is provided, get their company ID to include even if deactivated
                $assignedUserCompanyId = null;
                if ($assignedUserId) {
                    $assignedUser = User::find($assignedUserId);
                    if ($assignedUser && $assignedUser->company_id) {
                        $assignedUserCompanyId = $assignedUser->company_id;
                        // Add assigned user's company to the list if not already included
                        if (!in_array($assignedUserCompanyId, $activePartnerCompanies)) {
                            $activePartnerCompanies[] = $assignedUserCompanyId;
                        }
                    }
                }

                if (empty($activePartnerCompanies)) {
                    \Log::info("No active partner companies found");
                    return response()->json([
                        'success' => true,
                        'users' => [],
                        'debug' => [
                            'service_id' => $serviceId,
                            'equipment_ids' => $equipmentIds,
                            'user_type' => $userType,
                            'message' => 'No active partner companies found'
                        ]
                    ]);
                }

                // Get users from active partner companies (or assigned user's company)
                // Include deactivated user if they are already assigned to this task
                $query = User::whereIn('company_id', $activePartnerCompanies);
                
                if ($assignedUserId) {
                    // Include assigned user even if deactivated, and all active users
                    $query->where(function($q) use ($assignedUserId) {
                        $q->where('is_active', true)
                          ->orWhere('id', $assignedUserId);
                    });
                } else {
                    // Only active users for new assignments
                    $query->where('is_active', true);
                }

                \Log::info("Querying users from partner companies: " . json_encode($partnerCompanies->toArray()));
            }

            // Don't filter by location - show all resources but mark nearby ones
            // Location filtering will be handled in the frontend display
            
            // Filter users who have approved skills for the service AND/OR equipment
            $query->whereHas('skills', function ($q) use ($serviceId, $equipmentIds) {
                $q->where('approval_status', 'approved')
                  ->where(function ($subQ) use ($serviceId, $equipmentIds) {
                      // User has skills for the service
                      if ($serviceId) {
                          $subQ->where('service_id', $serviceId);
                      }
                      // OR user has skills for any of the selected equipment (only if equipment is selected)
                      if (!empty($equipmentIds)) {
                          if ($serviceId) {
                              $subQ->orWhereIn('equipment_id', $equipmentIds);
                          } else {
                              $subQ->whereIn('equipment_id', $equipmentIds);
                          }
                      }
                  });
            });
            
            $users = $query->with([
                'skills' => function ($q) use ($serviceId, $equipmentIds) {
                    $q->where('approval_status', 'approved')
                      ->with(['service', 'equipment'])
                      ->where(function ($subQ) use ($serviceId, $equipmentIds) {
                          if ($serviceId) {
                              $subQ->where('service_id', $serviceId);
                          }
                          if (!empty($equipmentIds)) {
                              if ($serviceId) {
                                  $subQ->orWhereIn('equipment_id', $equipmentIds);
                              } else {
                                  $subQ->whereIn('equipment_id', $equipmentIds);
                              }
                          }
                      });
                }
            ])->get();

            if ($userType === 'nearby') {
                $users = $users->take(5);
            }
            
            \Log::info("Found {$users->count()} users with skills for user_type: {$userType}");
            if ($users->count() > 0) {
                \Log::info("User names: " . $users->pluck('name')->implode(', '));
                \Log::info("User company IDs: " . $users->pluck('company_id')->unique()->implode(', '));
            }
            
            
            // Process users to include detailed skill information and availability
            $users = $users->map(function ($user) use ($serviceId, $equipmentIds, $taskStartDate, $currentProjectId) {
                // Service skills with details (always show if user has service skills)
                $user->service_skills = $user->skills->where('service_id', $serviceId)->map(function($skill) {
                    return [
                        'level' => $skill->level,
                        'service_name' => $skill->service ? $skill->service->name : 'Unknown Service'
                    ];
                })->values()->toArray();
                
                // Equipment skills with details (only show if equipment is selected)
                $user->equipment_skills = [];
                if (!empty($equipmentIds)) {
                    $user->equipment_skills = $user->skills->whereIn('equipment_id', $equipmentIds)->map(function($skill) {
                        return [
                            'level' => $skill->level,
                            'equipment_name' => $skill->equipment ? $skill->equipment->name : 'Unknown Equipment'
                        ];
                    })->values()->toArray();
                }
                
                // All relevant skills (service + equipment)
                $user->all_relevant_skills = collect()
                    ->merge($user->service_skills)
                    ->merge($user->equipment_skills)
                    ->toArray();
                
                $user->skills_count = $user->skills->count();
                $user->hourly_rate = $user->per_hour_rate ? \App\Helpers\CurrencyHelper::format($user->per_hour_rate, 2) : 'Not set';
                
                // Check availability if task start date is provided
                $user->is_available = true;
                $user->availability_message = null;
                
                if ($taskStartDate) {
                    try {
                        $startDate = Carbon::parse($taskStartDate);
                        $dayOfWeek = strtolower($startDate->format('l')); // monday, tuesday, etc.
                        
                        // Check ResourceAllocation conflicts (hard bookings) - from confirmed OR in_progress projects
                        // Exclude current project if editing (currentProjectId will be null for create mode)
                        $hasAllocationConflict = ResourceAllocation::where('user_id', $user->id)
                            ->whereHas('project', function($query) use ($currentProjectId) {
                                // Check confirmed projects OR in_progress projects
                                $query->where(function($q) {
                                    $q->where('is_confirmed', 1)
                                      ->orWhere('status', 'in_progress');
                                });
                                // Exclude current project if editing
                                if ($currentProjectId) {
                                    $query->where('id', '!=', $currentProjectId);
                                }
                            })
                            ->where(function($query) use ($startDate) {
                                $query->where(function($q) use ($startDate) {
                                    // Check if start date falls within any existing allocation
                                    $q->where('start_date', '<=', $startDate->format('Y-m-d'))
                                      ->where('end_date', '>=', $startDate->format('Y-m-d'))
                                      ->where('booking_type', 'hard'); // Only check hard bookings
                                });
                            })
                            ->exists();
                        
                        // Check if user is assigned to another project's task on the same start date
                        $hasOtherProjectTaskConflict = false;
                        $otherProjectName = null;
                        
                        try {
                            // Check confirmed OR in_progress projects that might have the user assigned
                            $allProjects = Project::whereNotNull('work_plan')
                                ->where(function($query) {
                                    // Check confirmed projects OR in_progress projects
                                    $query->where('is_confirmed', 1)
                                          ->orWhere('status', 'in_progress');
                                })
                                ->select('id', 'name', 'work_plan')
                                ->get();
                            foreach ($allProjects as $project) {
                                // Skip current project if editing (for create form, currentProjectId will be null)
                                if ($currentProjectId && $project->id == $currentProjectId) {
                                    continue;
                                }
                                
                                // Check if this project has hard booking resource allocations
                                $hasHardBooking = ResourceAllocation::where('project_id', $project->id)
                                    ->where('booking_type', 'hard')
                                    ->exists();
                                
                                // Skip if project doesn't have hard booking
                                if (!$hasHardBooking) {
                                    continue;
                                }
                                
                                $workPlan = $project->work_plan ?? [];
                                if (is_array($workPlan)) {
                                    foreach ($workPlan as $task) {
                                        if (!is_array($task)) {
                                            continue;
                                        }
                                        
                                        // Get all assigned user IDs (single or multiple)
                                        $taskAssignedUserIds = [];
                                        if (!empty($task['assigned_user_id'])) {
                                            $taskAssignedUserIds[] = $task['assigned_user_id'];
                                        }
                                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                            $taskAssignedUserIds = array_merge($taskAssignedUserIds, $task['assigned_user_ids']);
                                        }
                                        $taskAssignedUserIds = array_unique($taskAssignedUserIds);
                                        
                                        $taskStartDateValue = $task['start_date'] ?? null;
                                        $taskEndDate = $task['end_date'] ?? null;
                                        $taskStatus = $task['status'] ?? 'todo';
                                        
                                        // Check if user is assigned and task is not completed
                                        if (in_array($user->id, $taskAssignedUserIds) && $taskStatus !== 'completed') {
                                            // Check if the requested start date falls within this task's date range
                                            if ($taskStartDateValue && $taskEndDate) {
                                                try {
                                                    $taskStart = Carbon::parse($taskStartDateValue);
                                                    $taskEnd = Carbon::parse($taskEndDate);
                                                    
                                                    if ($startDate->format('Y-m-d') >= $taskStart->format('Y-m-d') && 
                                                        $startDate->format('Y-m-d') <= $taskEnd->format('Y-m-d')) {
                                                        $hasOtherProjectTaskConflict = true;
                                                        $otherProjectName = $project->name ?? 'Unknown Project';
                                                        break 2; // Break out of both loops
                                                    }
                                                } catch (\Exception $e) {
                                                    // Skip invalid dates
                                                    continue;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            // Log error but don't fail the entire request
                            \Log::warning("Error checking other project conflicts", [
                                'error' => $e->getMessage(),
                                'file' => $e->getFile(),
                                'line' => $e->getLine(),
                                'user_id' => $user->id ?? null
                            ]);
                        }
                        
                        // Check weekly availability calendar
                        $availabilityCalendar = AvailabilityCalendar::where('user_id', $user->id)
                            ->where('day', $dayOfWeek)
                            ->first();
                        
                        $isUnavailableOnDay = false;
                        if ($availabilityCalendar) {
                            // If status is unavailable, booked, or holiday, user is not available
                            if (in_array($availabilityCalendar->status, ['unavailable', 'booked', 'holiday'])) {
                                $isUnavailableOnDay = true;
                            }
                        }
                        
                        // If there's a conflict or unavailable on the day, mark as unavailable
                        if ($hasAllocationConflict || $hasOtherProjectTaskConflict || $isUnavailableOnDay) {
                            $user->is_available = false;
                            if ($hasOtherProjectTaskConflict && $otherProjectName) {
                                $user->availability_message = "Already occupied in another project: {$otherProjectName}";
                            } elseif ($hasAllocationConflict) {
                                $user->availability_message = 'Already allocated on this day';
                            } else {
                                $user->availability_message = 'Unavailable on this day';
                            }
                            
                            // Calculate next availability date for users busy in other projects AND calendar-based unavailability
                            $nextAvailabilityDate = null;
                            $candidateDates = [];
                            
                            // Check ResourceAllocations - find the end date of allocations that extend beyond start date
                            // Only from confirmed projects (is_confirmed = 1)
                            // Exclude current project if editing
                            if ($hasAllocationConflict) {
                                $futureAllocations = ResourceAllocation::where('user_id', $user->id)
                                    ->whereHas('project', function($query) use ($currentProjectId) {
                                        // Check confirmed projects OR in_progress projects
                                        $query->where(function($q) {
                                            $q->where('is_confirmed', 1)
                                              ->orWhere('status', 'in_progress');
                                        });
                                        // Exclude current project if editing
                                        if ($currentProjectId) {
                                            $query->where('id', '!=', $currentProjectId);
                                        }
                                    })
                                    ->where('end_date', '>=', $startDate->format('Y-m-d'))
                                    ->where('booking_type', 'hard')
                                    ->orderBy('end_date', 'asc')
                                    ->get();
                                
                                foreach ($futureAllocations as $allocation) {
                                    $endDate = Carbon::parse($allocation->end_date);
                                    // Add 1 day after the allocation ends
                                    $candidateDates[] = $endDate->copy()->addDay();
                                }
                            }
                            
                            // Check other project tasks - find when they end
                            // Only from confirmed projects (is_confirmed = 1)
                            if ($hasOtherProjectTaskConflict) {
                                try {
                                    $allProjects = Project::whereNotNull('work_plan')
                                        ->where(function($query) {
                                            // Check confirmed projects OR in_progress projects
                                            $query->where('is_confirmed', 1)
                                                  ->orWhere('status', 'in_progress');
                                        })
                                        ->select('id', 'name', 'work_plan')
                                        ->get();
                                    foreach ($allProjects as $project) {
                                        if ($currentProjectId && $project->id == $currentProjectId) {
                                            continue;
                                        }
                                        
                                        // Check if this project has hard booking resource allocations
                                        $hasHardBooking = ResourceAllocation::where('project_id', $project->id)
                                            ->where('booking_type', 'hard')
                                            ->exists();
                                        
                                        if (!$hasHardBooking) {
                                            continue;
                                        }
                                        
                                        $workPlan = $project->work_plan ?? [];
                                        if (is_array($workPlan)) {
                                            foreach ($workPlan as $task) {
                                                if (!is_array($task)) {
                                                    continue;
                                                }
                                                
                                                // Get all assigned user IDs (single or multiple)
                                                $taskAssignedUserIds = [];
                                                if (!empty($task['assigned_user_id'])) {
                                                    $taskAssignedUserIds[] = $task['assigned_user_id'];
                                                }
                                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                                    $taskAssignedUserIds = array_merge($taskAssignedUserIds, $task['assigned_user_ids']);
                                                }
                                                $taskAssignedUserIds = array_unique($taskAssignedUserIds);
                                                
                                                $taskStartDateValue = $task['start_date'] ?? null;
                                                $taskEndDate = $task['end_date'] ?? null;
                                                $taskStatus = $task['status'] ?? 'todo';
                                                
                                                if (in_array($user->id, $taskAssignedUserIds) && $taskStatus !== 'completed') {
                                                    if ($taskStartDateValue && $taskEndDate) {
                                                        try {
                                                            $taskStart = Carbon::parse($taskStartDateValue);
                                                            $taskEnd = Carbon::parse($taskEndDate);
                                                            
                                                            // If the task overlaps with or extends beyond the requested start date
                                                            if ($taskEnd->format('Y-m-d') >= $startDate->format('Y-m-d')) {
                                                                // Add 1 day after the task ends
                                                                $candidateDates[] = $taskEnd->copy()->addDay();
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
                                    // Log but continue
                                }
                            }
                            
                            // Check availability calendar - find next available day according to calendar
                            if ($isUnavailableOnDay && $availabilityCalendar) {
                                // Start checking from the next day
                                $checkDate = $startDate->copy()->addDay();
                                $maxDaysToCheck = 30; // Check up to 30 days ahead
                                $daysChecked = 0;
                                
                                while ($daysChecked < $maxDaysToCheck) {
                                    $checkDayOfWeek = strtolower($checkDate->format('l'));
                                    
                                    // Check calendar for this day
                                    $dayCalendar = AvailabilityCalendar::where('user_id', $user->id)
                                        ->where('day', $checkDayOfWeek)
                                        ->first();
                                    
                                    // If no calendar entry or status is available, this day is available
                                    if (!$dayCalendar || !in_array($dayCalendar->status, ['unavailable', 'booked', 'holiday'])) {
                                        // Also check if there are no ResourceAllocation conflicts on this day
                                        // Only from confirmed projects (is_confirmed = 1)
                                        // Exclude current project if editing
                                        $hasConflictOnDay = ResourceAllocation::where('user_id', $user->id)
                                            ->whereHas('project', function($query) use ($currentProjectId) {
                                                // Check confirmed projects OR in_progress projects
                                                $query->where(function($q) {
                                                    $q->where('is_confirmed', 1)
                                                      ->orWhere('status', 'in_progress');
                                                });
                                                // Exclude current project if editing
                                                if ($currentProjectId) {
                                                    $query->where('id', '!=', $currentProjectId);
                                                }
                                            })
                                            ->where('start_date', '<=', $checkDate->format('Y-m-d'))
                                            ->where('end_date', '>=', $checkDate->format('Y-m-d'))
                                            ->where('booking_type', 'hard')
                                            ->exists();
                                        
                                        // Check if user is assigned to another project task on this day
                                        // Only from confirmed projects (is_confirmed = 1)
                                        $hasTaskConflictOnDay = false;
                                        try {
                                            $allProjects = Project::whereNotNull('work_plan')
                                                ->where(function($query) {
                                                    // Check confirmed projects OR in_progress projects
                                                    $query->where('is_confirmed', 1)
                                                          ->orWhere('status', 'in_progress');
                                                })
                                                ->select('id', 'name', 'work_plan')
                                                ->get();
                                            foreach ($allProjects as $project) {
                                                if ($currentProjectId && $project->id == $currentProjectId) {
                                                    continue;
                                                }
                                                
                                                $hasHardBooking = ResourceAllocation::where('project_id', $project->id)
                                                    ->where('booking_type', 'hard')
                                                    ->exists();
                                                
                                                if (!$hasHardBooking) {
                                                    continue;
                                                }
                                                
                                                $workPlan = $project->work_plan ?? [];
                                                if (is_array($workPlan)) {
                                                    foreach ($workPlan as $task) {
                                                        if (!is_array($task)) {
                                                            continue;
                                                        }
                                                        
                                                        // Get all assigned user IDs (single or multiple)
                                                        $taskAssignedUserIds = [];
                                                        if (!empty($task['assigned_user_id'])) {
                                                            $taskAssignedUserIds[] = $task['assigned_user_id'];
                                                        }
                                                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                                            $taskAssignedUserIds = array_merge($taskAssignedUserIds, $task['assigned_user_ids']);
                                                        }
                                                        $taskAssignedUserIds = array_unique($taskAssignedUserIds);
                                                        
                                                        $taskStartDateValue = $task['start_date'] ?? null;
                                                        $taskEndDate = $task['end_date'] ?? null;
                                                        $taskStatus = $task['status'] ?? 'todo';
                                                        
                                                        if (in_array($user->id, $taskAssignedUserIds) && $taskStatus !== 'completed') {
                                                            if ($taskStartDateValue && $taskEndDate) {
                                                                try {
                                                                    $taskStart = Carbon::parse($taskStartDateValue);
                                                                    $taskEnd = Carbon::parse($taskEndDate);
                                                                    
                                                                    if ($checkDate->format('Y-m-d') >= $taskStart->format('Y-m-d') && 
                                                                        $checkDate->format('Y-m-d') <= $taskEnd->format('Y-m-d')) {
                                                                        $hasTaskConflictOnDay = true;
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
                                            // Continue
                                        }
                                        
                                        // If no conflicts, this is the next available date
                                        if (!$hasConflictOnDay && !$hasTaskConflictOnDay) {
                                            $candidateDates[] = $checkDate->copy();
                                            break;
                                        }
                                    }
                                    
                                    $checkDate->addDay();
                                    $daysChecked++;
                                }
                            }
                            
                            // Find the earliest candidate date that is after the start date
                            if (!empty($candidateDates)) {
                                $validDates = array_filter($candidateDates, function($date) use ($startDate) {
                                    return $date->format('Y-m-d') > $startDate->format('Y-m-d');
                                });
                                
                                if (!empty($validDates)) {
                                    usort($validDates, function($a, $b) {
                                        return $a->format('Y-m-d') <=> $b->format('Y-m-d');
                                    });
                                    $nextAvailabilityDate = $validDates[0]->format('Y-m-d');
                                }
                            }
                            
                            $user->next_availability_date = $nextAvailabilityDate;
                        }
                    } catch (\Exception $e) {
                        // If date parsing fails, assume available
                        \Log::warning("Failed to parse task start date for availability check", [
                            'error' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'task_start_date' => $taskStartDate ?? null
                        ]);
                    }
                }
                
                // Convert to array to ensure proper JSON serialization with all custom properties
                $userArray = $user->toArray();
                // Add custom properties that were dynamically added
                $userArray['service_skills'] = $user->service_skills ?? [];
                $userArray['equipment_skills'] = $user->equipment_skills ?? [];
                $userArray['all_relevant_skills'] = $user->all_relevant_skills ?? [];
                $userArray['skills_count'] = $user->skills_count ?? 0;
                $userArray['hourly_rate'] = $user->hourly_rate ?? 'Not set';
                // Explicitly set availability as boolean
                $userArray['is_available'] = (bool) ($user->is_available ?? true);
                $userArray['availability_message'] = $user->availability_message ?? null;
                $userArray['next_availability_date'] = $user->next_availability_date ?? null;
                
                return $userArray;
            })
            // Filter out users who don't have any relevant skills
            ->filter(function ($user) {
                return count($user['all_relevant_skills'] ?? []) > 0;
            })
            ->values(); // Reset array keys
            
            
            \Log::info("Returning {$users->count()} users for user_type: {$userType}");
            
                return response()->json([
                    'success' => true,
                    'users' => $users,
                    'debug' => [
                        'service_id' => $serviceId,
                        'equipment_ids' => $equipmentIds,
                        'user_type' => $userType,
                        'job_type' => $jobType,
                        'workstation_country' => $workstationCountry,
                        'workstation_city' => $workstationCity,
                        'total_users_found' => $users->count(),
                        'query_conditions' => [
                            'company_id' => Auth::user()->company_id,
                            'is_active' => true,
                            'location_filter_applied' => false, // Always show all resources
                            'filter_type' => 'all_resources_with_nearby_highlighting',
                            'workstation_location' => $jobType === 'onsite' && $workstationCountry && $workstationCity ? [
                                'country' => $workstationCountry,
                                'city' => $workstationCity
                            ] : null
                        ],
                        'sample_user_skills' => $users->count() > 0 ? [
                            'user_name' => $users->first()['name'] ?? null,
                            'service_skills' => $users->first()['service_skills'] ?? [],
                            'equipment_skills' => $users->first()['equipment_skills'] ?? [],
                            'all_relevant_skills' => $users->first()['all_relevant_skills'] ?? []
                        ] : null
                    ]
                ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading users: ' . $e->getMessage()
            ], 500);
        }
    }
}
