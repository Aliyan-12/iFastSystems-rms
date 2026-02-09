<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Models\User;
use App\Notifications\SkillNotification;
use App\Services\EmailTemplateService;
use App\Helpers\MailSettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SkillController extends Controller
{
    /**
     * List current user's skills (optional view).
     */
    public function index()
    {
        $skills = Skill::with(['service', 'equipment'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('skills.index', compact('skills')); // optional view
    }

    /**
     * Show create form (optional if only using tab).
     */
    public function create()
    {
        return view('skills.create'); // optional
    }

    /**
     * Store a single skill (optional; tab uses bulkStore instead).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'service_id'     => ['required','integer','exists:services,id'],
            'sub_service_id' => ['nullable','integer','exists:sub_services,id'],
            'level'          => ['required', Rule::in(['beginner','intermediate','advanced'])],
        ]);

        Skill::create([
            'user_id'      => Auth::id(),
            'service_id'   => $data['service_id'],
            'equipment_id' => $data['sub_service_id'] ?? null, // map to your column
            'level'        => $data['level'],
        ]);

        return back()->with('success', 'Skill added.');
    }

    /**
     * Bulk create/update from the Skills tab table.
     * Accepts: skills[n][service_id|sub_service_id|level]
     */
    public function bulkStore(Request $request)
    {
        $payload = $request->validate([
            'skills'                          => ['required','array','min:1'],
            'skills.*.equipment_id'             => ['required','integer','exists:equipments,id'],
            'skills.*.service_id'         => ['nullable','integer','exists:services,id'],
            'skills.*.level'                  => ['required', Rule::in(['beginner','intermediate','advanced'])],
        ]);

        $userId  = Auth::id();
        $keepIds = [];

        DB::transaction(function () use ($payload, $userId, &$keepIds) {
            foreach ($payload['skills'] as $row) {
                $skill = Skill::updateOrCreate(
                    [
                        'user_id'      => $userId,
                        'service_id'   => $row['service_id'],
                        'equipment_id' => $row['equipment_id'] ?? null, // map
                    ],
                    [
                        'level' => $row['level'],
                    ]
                );

                $keepIds[] = $skill->id;
            }

            // Remove any user skills not present in the new payload
            if (!empty($keepIds)) {
                Skill::where('user_id', $userId)->whereNotIn('id', $keepIds)->delete();
            } else {
                Skill::where('user_id', $userId)->delete();
            }
        });

        return redirect()->route('profile.show', ['tab' => 'skills'])
            ->with('success', 'Skills saved successfully.');
    }

    /**
     * Show edit form (optional).
     */
    public function edit(Skill $skill)
    {
        $this->authorizeSkill($skill);
        return view('skills.edit', compact('skill')); // optional
    }

    /**
     * Update a single skill.
     */
    public function update(Request $request, Skill $skill)
    {
        $this->authorizeSkill($skill);

        $data = $request->validate([
            'service_id'     => ['required','integer','exists:services,id'],
            'sub_service_id' => ['nullable','integer','exists:sub_services,id'],
            'level'          => ['required', Rule::in(['beginner','intermediate','advanced'])],
        ]);

        $skill->update([
            'service_id'   => $data['service_id'],
            'equipment_id' => $data['sub_service_id'] ?? null, // map
            'level'        => $data['level'],
        ]);

        return back()->with('success', 'Skill updated.');
    }

    /**
     * Delete a single skill.
     */
    public function destroy(Skill $skill)
    {
        $this->authorizeSkill($skill);
        $skill->delete();

        return back()->with('success', 'Skill deleted.');
    }

    /**
     * Ensure the skill belongs to the authenticated user.
     */
    private function authorizeSkill(Skill $skill): void
    {
        if ($skill->user_id !== Auth::id()) {
            abort(403);
        }
    }

    public function updateskills(Request $request, $id)
{
    try {
        $request->validate([
            'level' => 'required|in:beginner,intermediate,advanced',
        ]);

        $skill = Skill::with(['service', 'equipment', 'user'])->findOrFail($id);
        $oldLevel = $skill->level;
        $skill->update([
            'level' => $request->level,
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now()
        ]);

        // Send notification and email to resource
        if ($skill->user) {
            $skillName = $skill->service ? $skill->service->name : ($skill->equipment ? $skill->equipment->name : 'Skill');
            $newLevel = ucfirst($request->level);
            
            // Send notification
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
            
            try {
                $skill->user->notify($notification);
            } catch (\Exception $e) {
                \Log::error('Failed to send skill update notification: ' . $e->getMessage());
            }
            
            // Send email
            $this->sendSkillEmail(
                collect([$skill->user]),
                "Skill Updated: {$skillName}",
                "Your skill has been updated by your Resource Manager:\n\n" .
                "Skill: {$skillName}\n" .
                "Previous Level: " . ucfirst($oldLevel ?? 'N/A') . "\n" .
                "New Level: {$newLevel}\n" .
                "Type: " . ucfirst($skill->skill_type) . "\n\n" .
                "Your skill is now active with the updated level.",
                $skill,
                $skill->user
            );
        }

        return redirect()->back()->with('success', 'Skill updated successfully!');
    } catch (\Illuminate\Validation\ValidationException $e) {
        return back()->withErrors($e->validator)->withInput();
    } catch (\Exception $e) {
        return back()->with('error', 'Something went wrong: ' . $e->getMessage());
    }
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
}
