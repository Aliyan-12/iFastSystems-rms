<?php

namespace App\Http\Controllers;

use App\Models\AvailabilityCalendar;
use App\Models\Skill;
use App\Models\Service;
use App\Models\Equipment;
use App\Models\User;
use App\Notifications\SkillNotification;
use App\Services\EmailTemplateService;
use App\Helpers\MailSettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    private array $days = [
        ['key' => 'monday', 'label' => 'Monday'],
        ['key' => 'tuesday', 'label' => 'Tuesday'],
        ['key' => 'wednesday', 'label' => 'Wednesday'],
        ['key' => 'thursday', 'label' => 'Thursday'],
        ['key' => 'friday', 'label' => 'Friday'],
        ['key' => 'saturday', 'label' => 'Saturday'],
        ['key' => 'sunday', 'label' => 'Sunday'],
    ];

    private function userCanUseTimeSlots($user): bool
    {
        return $user->hasAnyRole(['team', 'Team']);
    }

    private function userCanUseSkills($user): bool
    {
        return $user->hasAnyRole(['staff', 'team', 'Team']);
    }

    public function show(Request $request)
    {
        $user = Auth::user();

        $isSuperAdmin = $user->hasRole('super-admin');
        $isStaff      = $user->hasRole('staff');
        $isTeam       = $this->userCanUseTimeSlots($user);

        $showTimeSlots = $isTeam;
        $showSkills    = $this->userCanUseSkills($user);

        // Get cities for user's current country (JavaScript will load cities dynamically)
        $userCountryId = $this->getCountryId($user->country);
        $citiesForCountry = $this->getCitiesForCountry($userCountryId);

        // ===== Skills payload (Service Categories, Parent Services, Services, Equipment Categories, Equipments + Existing skills) =====
        $serviceCategories = collect();
        $parentServices = collect();
        $services = collect();
        $equipmentCategories = collect();
        $equipments = collect();
        $existingSkills = [];

        if ($showSkills) {
            // Filter by company_id if user has one
            // If user's company is a partner company, use owner company's ID
            $companyId = $user->company_id;
            if ($companyId) {
                $userCompany = \App\Models\Company::find($companyId);
                if ($userCompany && $userCompany->isPartnerCompany()) {
                    // Use owner company's ID for partner companies
                    $companyId = $userCompany->parent_company_id;
                }
            }
            
            // Service hierarchy data - only active
            $serviceCategoriesQuery = \App\Models\ServiceCategory::select('id', 'name')
                ->where('is_active', true);
            if ($companyId) {
                $serviceCategoriesQuery->where('company_id', $companyId);
            }
            $serviceCategories = $serviceCategoriesQuery->orderBy('name')->get();

            $parentServicesQuery = \App\Models\ParentService::select('id', 'name', 'category_id')
                ->where('is_active', true);
            if ($companyId) {
                $parentServicesQuery->whereHas('category', function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where('is_active', true);
                });
            }
            $parentServices = $parentServicesQuery->orderBy('name')->get();

            $servicesQuery = \App\Models\Service::select('id', 'name', 'category_id', 'parent_service_id')
                ->where('is_active', true);
            if ($companyId) {
                $servicesQuery->whereHas('category', function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where('is_active', true);
                });
            }
            $services = $servicesQuery->orderBy('name')->get();

            // Equipment hierarchy data - only active
            $equipmentCategoriesQuery = \App\Models\EquipmentCategory::select('id', 'name')
                ->where('is_active', true);
            if ($companyId) {
                $equipmentCategoriesQuery->where('company_id', $companyId);
            }
            $equipmentCategories = $equipmentCategoriesQuery->orderBy('name')->get();

            $equipmentsQuery = Equipment::select('id', 'name', 'category_id')
                ->where('is_active', true);
            if ($companyId) {
                $equipmentsQuery->whereHas('category', function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where('is_active', true);
                });
            }
            $equipments = $equipmentsQuery->orderBy('name')->get();

            // IMPORTANT: send as plain array for JS prefill (id, skill_type, service_id, equipment_id, level, approval_status)
            $existingSkills = Skill::where('user_id', $user->id)
                ->get(['id', 'skill_type', 'service_id', 'equipment_id', 'level', 'approval_status', 'approved_at', 'rejection_reason'])
                ->map(fn($s) => [
                    'id'               => $s->id,
                    'skill_type'       => $s->skill_type ?? 'service', // default to service for backward compatibility
                    'service_id'       => $s->service_id,
                    'equipment_id'     => $s->equipment_id,
                    'level'            => $s->level,
                    'approval_status'  => $s->approval_status ?? 'pending',
                    'approved_at'      => $s->approved_at,
                    'rejection_reason' => $s->rejection_reason,
                ])
                ->values()
                ->toArray(); // ← ensure array, not collection
        }

        // ===== Availability
        $availability = [];
        if ($showTimeSlots) {
            $rules = AvailabilityCalendar::where('user_id', $user->id)
                ->whereNotNull('day')
                ->get()
                ->keyBy('day');

            foreach ($this->days as $d) {
                $row = $rules[$d['key']] ?? null;
                $isWorkday = in_array($d['key'], ['monday','tuesday','wednesday','thursday','friday'], true);
                $raw    = $row->status ?? null;
                $active = $raw === 'available';

                $availability[$d['key']] = [
                    'status' => $row ? ($active ? 'active' : 'inactive') : ($isWorkday ? 'active' : 'inactive'),
                    'start'  => $row->available_from ?? ($isWorkday ? '09:00' : null),
                    'end'    => $row->available_to   ?? ($isWorkday ? '17:00' : null),
                ];
            }
        }

        // ===== Tabs
        $allowedTabs = ['profile','password','timeslots'];
        if ($showSkills) {
            $allowedTabs[] = 'skills';
        }

        $activeTab = in_array($request->get('tab'), $allowedTabs, true)
            ? $request->get('tab')
            : 'profile';

        if (!$showTimeSlots && $activeTab === 'timeslots') {
            $activeTab = 'profile';
        }
        if (!$showSkills && $activeTab === 'skills') {
            $activeTab = 'profile';
        }

        return view('userprofile.manage', [
            'user'           => $user,
            'days'           => $this->days,
            'availability'   => $availability,
            'activeTab'      => $activeTab,
            'showTimeSlots'  => $showTimeSlots,
            'isSuperAdmin'   => $isSuperAdmin,
            'isStaff'        => $isStaff,
            'isTeam'         => $isTeam,

            // Skills data for the new UI
            'showSkills'     => $showSkills,
            'serviceCategories' => $serviceCategories,
            'parentServices'    => $parentServices,
            'services'          => $services,
            'equipmentCategories' => $equipmentCategories,
            'equipments'        => $equipments,
            'existingSkills'    => $existingSkills, // ← now plain array so the JS can prefill and remain editable
            
            // Location data
            'countries' => \App\Models\Country::active()->orderBy('name')->get(),
            'currentCountryId' => $this->getCountryId($user->country),
            'currentCityId' => $this->getCityId($user->city),
            'cities' => $citiesForCountry,
        ]);
    }

    public function store(Request $request)
    {
        return redirect()->route('profile.show');
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('super-admin');

        $base = [
            'name'          => ['required','string','max:255'],
            'email'         => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
            'phone'         => ['nullable','string','max:50'],
            'profile_image' => ['nullable','image','mimes:jpeg,png,jpg,gif','max:2048'],
            'two_factor_enabled' => ['nullable', 'boolean'],
        ];

        $extra = $isSuperAdmin ? [] : [
            'country_id'    => ['nullable','exists:countries,id'],
            'city_id'       => ['nullable','exists:cities,id'],
            'address'       => ['nullable','string','max:500'],
        ];
        $isTeam       = $this->userCanUseTimeSlots($user);
        // Add longitude and latitude validation only for team users
        if ($isTeam) {
            $extra['longitude'] = ['nullable','numeric'];
            $extra['latitude'] = ['nullable','numeric'];
        }

        $validated = $request->validate($base + $extra);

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

        // Replace IDs with names in validated data
        if (!$isSuperAdmin) {
            $validated['country'] = $countryName;
            $validated['city'] = $cityName;
            unset($validated['country_id'], $validated['city_id']);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $validated['profile_image'] = $request->file('profile_image')->store('users/avatars','public');
        } elseif ($request->boolean('remove_profile_image')) {
            // Remove existing profile image if requested
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $validated['profile_image'] = null;
        }

        if (!$isSuperAdmin && !$user->hasRole('admin')) {
            $validated['two_factor_enabled'] = $request->has('two_factor_enabled');
        }

        unset($validated['role']);

        $user->update($validated);

        // Debug: Log the updated user data
        \Log::info('Profile Update - User Updated:', [
            'longitude' => $user->longitude,
            'latitude' => $user->latitude,
            'country' => $user->country,
            'city' => $user->city
        ]);

        return redirect()->route('profile.show', ['tab' => 'profile'])
            ->with('success', 'Profile updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        return $this->update($request);
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required'],
            'new_password'     => ['required','string','min:8','confirmed'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.'])
                         ->withInput()
                         ->with('tab', 'password');
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return redirect()->route('profile.show', ['tab' => 'password'])
            ->with('success', 'Password updated.');
    }

    public function updateAvailability(Request $request)
    {
        $user = Auth::user();

        if (! $this->userCanUseTimeSlots($user)) {
            return redirect()->route('profile.show', ['tab' => 'profile'])
                ->with('error', 'You do not have permission to update availability.');
        }

        $payload = $request->input('availability', []);

        foreach ($this->days as $d) {
            $key = $d['key'];
            $row = $payload[$key] ?? null;
            if ($row === null) {
                continue;
            }

            $statusStr   = $row['status'] ?? 'inactive';
            $statusValue = $statusStr === 'active' ? 'available' : 'unavailable';
            $start       = $row['start']  ?? null;
            $end         = $row['end']    ?? null;

            if ($statusStr === 'active') {
                $startTime = $row['start'] ?? '';
                $endTime   = $row['end'] ?? '';
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $startTime)) {
                    return back()->withErrors([
                        "availability.$key.start" => "The start time must be in HH:MM format (e.g., 09:00)."
                    ])->withInput()->with('tab', 'timeslots');
                }
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $endTime)) {
                    return back()->withErrors([
                        "availability.$key.end" => "The end time must be in HH:MM format (e.g., 17:00)."
                    ])->withInput()->with('tab', 'timeslots');
                }
                if (strtotime($endTime) <= strtotime($startTime)) {
                    return back()->withErrors([
                        "availability.$key.end" => "The end time must be after the start time."
                    ])->withInput()->with('tab', 'timeslots');
                }
            }

            AvailabilityCalendar::updateOrCreate(
                ['user_id' => $user->id, 'day' => $key],
                [
                    'status'         => $statusValue,
                    'available_from' => $statusStr === 'active' ? $start : null,
                    'available_to'   => $statusStr === 'active' ? $end   : null,
                    'date'           => null,
                    'reason'         => null,
                ]
            );
        }

        return redirect()->route('profile.show', ['tab' => 'timeslots'])
            ->with('success', 'Availability updated successfully.');
    }

    public function saveAvailability(Request $request)
    {
        return $this->updateAvailability($request);
    }

    /**
     * Save Skills (bulk) — staff & team only.
     * Accepts: skills[n][equipment_id|service_id|level|id|_delete]
     */
    public function saveSkills(Request $request)
    {
        $user = Auth::user();
        if (! $this->userCanUseSkills($user)) {
            abort(403, 'You do not have permission to update skills.');
        }

        // Custom validation for skills array
        $request->validate([
            'skills' => ['required', 'array', 'min:1'],
        ]);

        $skills = $request->input('skills', []);
        $errors = [];

        foreach ($skills as $index => $skill) {
            $skillType = $skill['skill_type'] ?? null;
            
            // Clean and validate skill_type
            $skillType = trim(strtolower($skillType ?? ''));
            // Validate skill_type
            if (!$skillType || !in_array($skillType, ['service', 'equipment'])) {
                $errors["skills.{$index}.skill_type"] = 'Skill type must be either service or equipment.';
                continue; // Skip further validation if skill_type is invalid
            }
            
            // For existing skills, we don't need to validate service_id/equipment_id/level
            // as they already exist in the database
            $isExistingSkill = !empty($skill['id']);
            
            if (!$isExistingSkill) {
                // Only validate for new skills
                if ($skillType === 'service') {
                    if (!isset($skill['service_id']) || empty($skill['service_id'])) {
                        $errors["skills.{$index}.service_id"] = 'Service is required for service type skills.';
                    } elseif (!is_numeric($skill['service_id'])) {
                        $errors["skills.{$index}.service_id"] = 'Service must be a valid number.';
                    }
                }
                
                if ($skillType === 'equipment') {
                    if (!isset($skill['equipment_id']) || empty($skill['equipment_id'])) {
                        $errors["skills.{$index}.equipment_id"] = 'Equipment is required for equipment type skills.';
                    } elseif (!is_numeric($skill['equipment_id'])) {
                        $errors["skills.{$index}.equipment_id"] = 'Equipment must be a valid number.';
                    }
                }
                
                // Validate level for new skills only
                if (!isset($skill['level']) || empty($skill['level']) || !in_array($skill['level'], ['beginner', 'intermediate', 'advanced'])) {
                    $errors["skills.{$index}.level"] = 'Experience level is required and must be beginner, intermediate, or advanced.';
                }
            }
            
            // Level changes are not allowed for existing skills (only new skills can set level)
            if (!empty($skill['id'])) {
                $existingSkill = Skill::find($skill['id']);
                if ($existingSkill && isset($skill['level']) && $existingSkill->level !== $skill['level']) {
                    $errors["skills.{$index}.level"] = 'Experience level cannot be modified for existing skills. It can only be set when adding new skills.';
                }
            }
        }

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput()->with('tab', 'skills');
        }

        $validated = $request->all();
        $newSkills = []; // Track newly created skills
        $deletedSkills = []; // Track deleted skills
        
        // Load user with resource manager relationship
        $user->load('resourceManager');

        DB::transaction(function () use ($validated, $user, &$newSkills, &$deletedSkills) {
            foreach ($validated['skills'] as $row) {
                $id           = $row['id'] ?? null;
                $skillType    = $row['skill_type'];
                $equipmentId  = $row['equipment_id'] ?? null;
                $serviceId    = $row['service_id'] ?? null;
                $level        = $row['level'] ?? null;
                $toDelete     = !empty($row['_delete']) && (string)$row['_delete'] === '1';

                if ($id) {
                    $skill = Skill::where('id', $id)->where('user_id', $user->id)->first();
                    if (! $skill) {
                        continue; // ignore rows not belonging to this user
                    }

                    if ($toDelete) {
                        // Capture skill data before deletion for notification
                        $skill->load(['service', 'equipment']);
                        $deletedSkills[] = clone $skill;
                        
                        $skill->delete();
                        continue;
                    }

                    // For existing skills, only update skill_type
                    // Don't change service_id, equipment_id, or level as they're read-only
                    $updateData = [
                        'skill_type' => $skillType,
                    ];

                    $skill->update($updateData);
                } else {
                    // This is a new skill (no ID provided)
                    $createData = [
                        'user_id'      => $user->id,
                        'skill_type'   => $skillType,
                        'approval_status' => 'pending', // New skills start as pending
                    ];
                    
                    // Only set level if it's provided
                    if ($level !== null) {
                        $createData['level'] = $level;
                    }

                    if ($skillType === 'service') {
                        $createData['service_id'] = $serviceId;
                        $createData['equipment_id'] = null;
                        $uniqueKey = [
                            'user_id'      => $user->id,
                            'service_id'   => $serviceId,
                        ];
                    } else {
                        $createData['equipment_id'] = $equipmentId;
                        $createData['service_id'] = null;
                        $uniqueKey = [
                            'user_id'      => $user->id,
                            'equipment_id' => $equipmentId,
                        ];
                    }

                    // Check if skill already exists
                    $existingSkill = Skill::where($uniqueKey)->first();
                    if (!$existingSkill) {
                        // Create new skill
                        $skill = Skill::create($createData);
                        $newSkills[] = $skill->fresh(['service', 'equipment']);
                    } else {
                        // Update existing skill (shouldn't happen in normal flow, but handle it)
                        $existingSkill->update($createData);
                    }
                }
            }
            // only delete rows explicitly marked with _delete=1
        });

        // Send notifications
        if (!empty($newSkills) || !empty($deletedSkills)) {
            $recipients = $this->getNotificationRecipients($user);
            
            foreach ($recipients as $resourceManager) {
                // Notify for New Skills
                foreach ($newSkills as $skill) {
                    $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
                    $level = ucfirst($skill->level ?? 'N/A');
                    
                    // Send notification
                    $notification = new SkillNotification(
                        'skill_added',
                        'New Skill Added',
                        "{$user->name} has added a new skill: {$skillName} (Level: {$level}). Please review and approve.",
                        $skill,
                        $user,
                        route('staff.show', $user),
                        'mdi:school',
                        'info'
                    );
                    
                    try {
                        $resourceManager->notify($notification);
                    } catch (\Exception $e) {
                        \Log::error('Failed to send skill notification: ' . $e->getMessage());
                    }
                    
                    // Send email
                    $this->sendSkillEmail(
                        collect([$resourceManager]),
                        "New Skill Added by {$user->name}",
                        "{$user->name} has added a new skill that requires your approval:\n\n" .
                        "Skill: {$skillName}\n" .
                        "Level: {$level}\n" .
                        "Type: " . ucfirst($skill->skill_type) . "\n\n" .
                        "Please review and approve this skill.",
                        $skill,
                        $user
                    );
                }
                
                // Notify for Deleted Skills
                foreach ($deletedSkills as $skill) {
                    $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
                    $level = ucfirst($skill->level ?? 'N/A');
                    
                    // Send notification
                    $notification = new SkillNotification(
                        'skill_deleted', // You might need a specific type for deletion or reuse generic
                        'Skill Deleted',
                        "{$user->name} has deleted a skill: {$skillName} (Level: {$level}).",
                        $skill, // Note: passing deleted model might be tricky if notification relies on existence, but here it's just data container
                        $user,
                        route('staff.show', $user),
                        'mdi:delete',
                        'warning'
                    );
                    
                    try {
                        $resourceManager->notify($notification);
                    } catch (\Exception $e) {
                        \Log::error('Failed to send skill deletion notification: ' . $e->getMessage());
                    }
                    
                    // Send email
                    $this->sendSkillEmail(
                        collect([$resourceManager]),
                        "Skill Deleted by {$user->name}",
                        "{$user->name} has deleted the following skill:\n\n" .
                        "Skill: {$skillName}\n" .
                        "Level: {$level}\n" .
                        "Type: " . ucfirst($skill->skill_type) . "\n\n" .
                        "This action helps keep the skill profile up to date.",
                        $skill, // Passing null or cloned object, carefully checked in email service
                        $user
                    );
                }
            }
        }

        // keep user on Skills tab and show success
        return redirect()->route('profile.show', ['tab' => 'skills'])->with('success', 'Skills updated successfully.');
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
     * Delete individual skill via AJAX
     */
    public function deleteSkill(Request $request)
    {
        $user = Auth::user();
        if (!$this->userCanUseSkills($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete skills.'
            ], 403);
        }

        $request->validate([
            'skill_id' => 'required|integer|exists:skills,id'
        ]);

        $skillId = $request->input('skill_id');
        
        // Find skill and ensure it belongs to the current user
        $skill = Skill::where('id', $skillId)
                     ->where('user_id', $user->id)
                     ->first();

        if (!$skill) {
            return response()->json([
                'success' => false,
                'message' => 'Skill not found or you do not have permission to delete it.'
            ], 404);
        }

        try {
            // Load relationships for notification before deleting
            $skill->load(['service', 'equipment']);
            $deletedSkill = clone $skill;
            
            $skill->delete();
            
            // Send notifications
            $recipients = $this->getNotificationRecipients($user);
            
            foreach ($recipients as $resourceManager) {
                $skillName = $deletedSkill->service ? $deletedSkill->service->name : ($deletedSkill->equipment ? $deletedSkill->equipment->name : 'Skill');
                $level = ucfirst($deletedSkill->level ?? 'N/A');
                
                // Send notification
                $notification = new SkillNotification(
                    'skill_deleted',
                    'Skill Deleted',
                    "{$user->name} has deleted a skill: {$skillName} (Level: {$level}).",
                    $deletedSkill,
                    $user,
                    route('staff.show', $user),
                    'mdi:delete',
                    'warning'
                );
                
                try {
                    $resourceManager->notify($notification);
                } catch (\Exception $e) {
                    \Log::error('Failed to send skill deletion notification: ' . $e->getMessage());
                }
                
                // Send email
                $this->sendSkillEmail(
                    collect([$resourceManager]),
                    "Skill Deleted by {$user->name}",
                    "{$user->name} has deleted the following skill:\n\n" .
                    "Skill: {$skillName}\n" .
                    "Level: {$level}\n" .
                    "Type: " . ucfirst($deletedSkill->skill_type) . "\n\n" .
                    "This action helps keep the skill profile up to date.",
                    $deletedSkill,
                    $user
                );
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Skill deleted successfully.'
            ]);
        } catch (\Exception $e) {
            \Log::error('Error deleting skill: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error deleting skill. Please try again.'
            ], 500);
        }
    }

    // ⬇️ AJAX endpoints for hierarchical selections
    
    // Get parent services for a service category
    public function parentServicesForCategory($categoryId)
    {
        $user = Auth::user();
        if (! $this->userCanUseSkills($user)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // If user's company is a partner company, use owner company's ID
        $companyId = $user->company_id;
        if ($companyId) {
            $userCompany = \App\Models\Company::find($companyId);
            if ($userCompany && $userCompany->isPartnerCompany()) {
                $companyId = $userCompany->parent_company_id;
            }
        }

        $parentServicesQuery = \App\Models\ParentService::where('category_id', $categoryId)
            ->where('is_active', true)
            ->select('id', 'name');
        
        // Filter by company_id if user has one
        if ($companyId) {
            $parentServicesQuery->whereHas('category', function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->where('is_active', true);
            });
        }
        
        $parentServices = $parentServicesQuery->orderBy('name')->get();

        return response()->json(['data' => $parentServices]);
    }

    // Get services for a parent service
    public function servicesForParentService($parentServiceId)
    {
        $user = Auth::user();
        if (! $this->userCanUseSkills($user)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // If user's company is a partner company, use owner company's ID
        $companyId = $user->company_id;
        if ($companyId) {
            $userCompany = \App\Models\Company::find($companyId);
            if ($userCompany && $userCompany->isPartnerCompany()) {
                $companyId = $userCompany->parent_company_id;
            }
        }

        $servicesQuery = \App\Models\Service::where('parent_service_id', $parentServiceId)
            ->where('is_active', true)
            ->select('id', 'name');
        
        // Filter by company_id if user has one
        if ($companyId) {
            $servicesQuery->whereHas('category', function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->where('is_active', true);
            });
        }
        
        $services = $servicesQuery->orderBy('name')->get();

        return response()->json(['data' => $services]);
    }

    // Get equipments for an equipment category
    public function equipmentsForCategory($categoryId)
    {
        $user = Auth::user();
        if (! $this->userCanUseSkills($user)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // If user's company is a partner company, use owner company's ID
        $companyId = $user->company_id;
        if ($companyId) {
            $userCompany = \App\Models\Company::find($companyId);
            if ($userCompany && $userCompany->isPartnerCompany()) {
                $companyId = $userCompany->parent_company_id;
            }
        }

        $equipmentsQuery = Equipment::where('category_id', $categoryId)
            ->where('is_active', true)
            ->select('id', 'name');
        
        // Filter by company_id if user has one
        if ($companyId) {
            $equipmentsQuery->whereHas('category', function($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->where('is_active', true);
            });
        }
        
        $equipments = $equipmentsQuery->orderBy('name')->get();

        return response()->json(['data' => $equipments]);
    }

    // Legacy endpoint for backward compatibility
    public function servicesForEquipment(Equipment $equipment)
    {
        if (! $this->userCanUseSkills(Auth::user())) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $services = $equipment->services()
            ->select('services.id', 'services.name')
            ->orderBy('services.name')
            ->get();

        return response()->json(['data' => $services]);
    }

    /**
     * Get recipients for skill notifications
     */
    private function getNotificationRecipients($user)
    {
        $recipients = collect();

        // 1. If user has 'Team' role, notify their Team's Resource Manager(s)
        if ($user->hasRole('Team')) {
            // Load user's teams with their resource managers if not loaded
            if (!$user->relationLoaded('teams')) {
                 $user->load('teams.resourceManager');
            }
            
            foreach ($user->teams as $team) {
                if ($team->resourceManager) {
                    $recipients->push($team->resourceManager);
                }
            }
        } 
        
        // 2. Fallback: If no team RM found (or not Team role), try direct Resource Manager
        if ($recipients->isEmpty()) {
             // Load resource manager if not loaded
             if (!$user->relationLoaded('resourceManager')) {
                $user->load('resourceManager');
            }
            
            if ($user->resourceManager) {
                $recipients->push($user->resourceManager);
            }
        }
        
        // Deduplicate recipients
        return $recipients->unique('id');
    }

    /**
     * Get country ID by name
     */
    private function getCountryId($countryName)
    {
        if (!$countryName) {
            return null;
        }
        
        $country = \App\Models\Country::where('name', $countryName)->first();
        return $country ? $country->id : null;
    }

    /**
     * Get city ID by name
     */
    private function getCityId($cityName)
    {
        if (!$cityName) {
            return null;
        }
        
        $city = \App\Models\City::where('name', $cityName)->first();
        return $city ? $city->id : null;
    }

    /**
     * Get cities for a specific country
     */
    private function getCitiesForCountry($countryId)
    {
        if (!$countryId) {
            return collect();
        }
        
        return \App\Models\City::where('country_id', $countryId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
