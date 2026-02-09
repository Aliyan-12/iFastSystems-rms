<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use Illuminate\Http\Request;
use App\Services\EmailTemplateService;

class EmailTemplateController extends Controller
{
    /**
     * Display a listing of email templates.
     */
    public function index(Request $request)
    {
        // Prevent super admin from accessing templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $companyId = auth()->user()->company_id ?? null;
        
        if ($companyId) {
            // Auto-clone global templates that don't have company-specific versions
            $globalTemplates = EmailTemplate::whereNull('company_id')
                ->where('is_active', true)
                ->get();
            
            $companyTemplateNames = EmailTemplate::where('company_id', $companyId)
                ->pluck('name')
                ->toArray();
            
            foreach ($globalTemplates as $globalTemplate) {
                // If company doesn't have this template, clone it
                if (!in_array($globalTemplate->name, $companyTemplateNames)) {
                    $clonedTemplate = $globalTemplate->replicate();
                    $clonedTemplate->company_id = $companyId;
                    $clonedTemplate->save();
                }
            }
        }
        
        // Get company-specific template names to exclude from global templates
        $companyTemplateNames = EmailTemplate::where('company_id', $companyId)
            ->pluck('name')
            ->toArray();
        
        $query = EmailTemplate::where(function($q) use ($companyId, $companyTemplateNames) {
            // Show company-specific templates
            $q->where('company_id', $companyId);
            
            // Also show global templates, but exclude those whose names exist in company-specific templates
            $q->orWhere(function($subQ) use ($companyTemplateNames) {
                $subQ->whereNull('company_id');
                if (!empty($companyTemplateNames)) {
                    $subQ->whereNotIn('name', $companyTemplateNames);
                }
            });
        });
        
        // Filter by category if provided
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }
        
        // Search by name
        if ($request->has('q') && $request->q) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->q . '%')
                  ->orWhere('subject', 'LIKE', '%' . $request->q . '%');
            });
        }
        
        $templates = $query->orderBy('company_id') // Company-specific templates first (null comes after)
                          ->orderBy('category')
                          ->orderBy('name')
                          ->paginate(15);
        
        // Get categories from the filtered templates
        $categories = EmailTemplate::where(function($q) use ($companyId, $companyTemplateNames) {
            $q->where('company_id', $companyId);
            $q->orWhere(function($subQ) use ($companyTemplateNames) {
                $subQ->whereNull('company_id');
                if (!empty($companyTemplateNames)) {
                    $subQ->whereNotIn('name', $companyTemplateNames);
                }
            });
        })->distinct()->pluck('category');
        
        return view('email-templates.index', compact('templates', 'categories'));
    }

    /**
     * Show the form for creating a new template.
     */
    public function create(Request $request)
    {
        // Prevent super admin from accessing templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $template = null;
        
        // If cloning a template (usually from global template)
        if ($request->has('clone')) {
            $template = EmailTemplate::find($request->clone);
            if ($template) {
                // Create a copy but set company_id to make it company-specific
                $template = $template->replicate();
                $template->company_id = auth()->user()->company_id ?? null;
            }
        }
        
        return view('email-templates.create', compact('template'));
    }

    /**
     * Store a newly created template.
     */
    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id ?? null;
        
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:email_templates,name,NULL,id,company_id,' . $companyId
            ],
            'subject' => 'required|string|max:500',
            'from_name' => 'required|string|max:255',
            'body' => 'required|string',
            'variables' => 'nullable|string',
            'category' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
            'send_as_plaintext' => 'nullable|boolean',
        ]);

        // Auto-generate variables if not provided
        $variables = null;
        if ($request->filled('variables')) {
            $variables = json_decode($request->variables, true);
        }
        
        // If no variables provided, auto-generate based on category/name
        if (!$variables || empty($variables)) {
            $variables = $this->getDefaultVariables($request->category, $request->name);
        }

        EmailTemplate::create([
            'company_id' => $companyId,
            'name' => $request->name,
            'subject' => $request->subject,
            'from_name' => $request->from_name,
            'body' => $request->body,
            'variables' => $variables,
            'category' => $request->category,
            'is_active' => $request->has('is_active') ? false : true, // Inverted: checkbox checked = disabled = false
            'send_as_plaintext' => $request->has('send_as_plaintext') ? true : false,
        ]);

        return redirect()->route('email-templates.index')
            ->with('success', 'Email template created successfully.');
    }

    /**
     * Show the form for editing a template.
     */
    public function edit(EmailTemplate $emailTemplate)
    {
        // Prevent super admin from accessing templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $companyId = auth()->user()->company_id ?? null;
        
        // Prevent editing global templates
        if (is_null($emailTemplate->company_id) && $companyId) {
            return redirect()->route('email-templates.index')
                ->with('error', 'You cannot edit global templates. Create a company-specific template instead.');
        }
        
        // Ensure user can only edit their own company's templates
        if ($emailTemplate->company_id && $emailTemplate->company_id !== $companyId) {
            abort(403, 'Unauthorized');
        }
        
        return view('email-templates.edit', compact('emailTemplate'));
    }

    /**
     * Update the specified template.
     */
    public function update(Request $request, EmailTemplate $emailTemplate)
    {
        // Prevent super admin from updating templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $companyId = auth()->user()->company_id ?? null;
        
        // Prevent editing global templates
        if (is_null($emailTemplate->company_id) && $companyId) {
            return redirect()->route('email-templates.index')
                ->with('error', 'You cannot edit global templates. Create a company-specific template instead.');
        }
        
        // Ensure user can only edit their own company's templates
        if ($emailTemplate->company_id && $emailTemplate->company_id !== $companyId) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'subject' => 'required|string|max:500',
            'from_name' => 'required|string|max:255',
            'body' => 'required|string',
            'is_active' => 'nullable|boolean',
            'send_as_plaintext' => 'nullable|boolean',
        ]);

        $emailTemplate->update([
            'subject' => $request->subject,
            'from_name' => $request->from_name,
            'body' => $request->body,
            'is_active' => $request->has('is_active') ? false : true, // Inverted: checkbox checked = disabled = false
            'send_as_plaintext' => $request->has('send_as_plaintext') ? true : false,
        ]);

        return redirect()->route('email-templates.index')
            ->with('success', 'Email template updated successfully.');
    }

    /**
     * Remove the specified template.
     */
    public function destroy(EmailTemplate $emailTemplate)
    {
        // Prevent super admin from deleting templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $companyId = auth()->user()->company_id ?? null;
        
        // Prevent deleting global templates
        if (is_null($emailTemplate->company_id) && $companyId) {
            return redirect()->route('email-templates.index')
                ->with('error', 'You cannot delete global templates.');
        }
        
        // Ensure user can only delete their own company's templates
        if ($emailTemplate->company_id && $emailTemplate->company_id !== $companyId) {
            abort(403, 'Unauthorized');
        }
        
        $emailTemplate->delete();
        
        return redirect()->route('email-templates.index')
            ->with('success', 'Email template deleted successfully.');
    }

    /**
     * Preview template with sample data
     */
    public function preview(Request $request, EmailTemplate $emailTemplate)
    {
        // Prevent super admin from previewing templates
        if (auth()->user()->hasRole('super-admin')) {
            abort(403, 'Templates are managed by individual companies.');
        }
        
        $sampleVariables = [];
        
        // Generate sample variables based on template's defined variables or category
        $definedVariables = $emailTemplate->variables ?? [];
        if (!empty($definedVariables)) {
            foreach ($definedVariables as $varName => $varDesc) {
                if (str_contains($varName, 'project')) {
                    $sampleVariables[$varName] = 'Sample Project';
                } elseif (str_contains($varName, 'task')) {
                    $sampleVariables[$varName] = 'Sample Task';
                } elseif (str_contains($varName, 'user')) {
                    $sampleVariables[$varName] = 'John Doe';
                } elseif (str_contains($varName, 'company')) {
                    $sampleVariables[$varName] = 'Sample Company';
                } elseif (str_contains($varName, 'url')) {
                    $sampleVariables[$varName] = url('/') . '/' . str_replace('_url', '', $varName);
                } elseif (str_contains($varName, 'date') || str_contains($varName, 'due')) {
                    $sampleVariables[$varName] = date('Y-m-d');
                } elseif (str_contains($varName, 'amount') || str_contains($varName, 'price')) {
                    $sampleVariables[$varName] = '99.99';
                } else {
                    $sampleVariables[$varName] = 'Sample ' . str_replace('_', ' ', $varName);
                }
            }
        } else {
            // Fallback to category-based variables if no specific variables are defined
            if (str_contains($emailTemplate->name, 'project') || $emailTemplate->category === 'project') {
                $sampleVariables = [
                    'project_name' => 'Sample Project',
                    'project_status' => 'In Progress',
                    'user_name' => 'John Doe',
                    'company_name' => 'Sample Company',
                    'project_url' => url('/projects/1'),
                ];
            } elseif (str_contains($emailTemplate->name, 'task') || $emailTemplate->category === 'task') {
                $sampleVariables = [
                    'task_name' => 'Sample Task',
                    'project_name' => 'Sample Project',
                    'user_name' => 'John Doe',
                    'due_date' => date('Y-m-d'),
                    'task_url' => url('/tasks/1'),
                ];
            } elseif (str_contains($emailTemplate->name, 'subscription') || $emailTemplate->category === 'subscription') {
                $sampleVariables = [
                    'company_name' => 'Sample Company',
                    'plan_name' => 'Premium Plan',
                    'amount' => '99.99',
                    'billing_period' => 'Monthly',
                    'subscription_url' => url('/subscriptions'),
                ];
            } elseif (str_contains($emailTemplate->name, 'user') || $emailTemplate->category === 'user') {
                $sampleVariables = [
                    'user_name' => 'John Doe',
                    'company_name' => 'Sample Company',
                    'user_email' => 'john@example.com',
                    'login_url' => url('/login'),
                ];
            } else {
                $sampleVariables = [
                    'user_name' => 'John Doe',
                    'company_name' => 'Sample Company',
                ];
            }
        }

        $rendered = EmailTemplateService::render($emailTemplate->name, $sampleVariables, $emailTemplate->company_id);
        
        return response()->json([
            'subject' => $rendered['subject'] ?? $emailTemplate->subject,
            'body' => $rendered['body'] ?? $emailTemplate->body,
        ]);
    }
    
    /**
     * Get default variables based on category and template name
     */
    private function getDefaultVariables($category, $templateName = '')
    {
        $name = $templateName ?? '';
        
        if (str_contains($name, 'project') || $category === 'project') {
            return [
                'project_name' => 'Project name',
                'project_status' => 'Project status',
                'user_name' => 'User name',
                'company_name' => 'Company name',
                'project_url' => 'Project URL'
            ];
        } elseif (str_contains($name, 'task') || $category === 'task') {
            return [
                'task_name' => 'Task name',
                'project_name' => 'Project name',
                'user_name' => 'User name',
                'due_date' => 'Due date',
                'task_url' => 'Task URL'
            ];
        } elseif (str_contains($name, 'subscription') || $category === 'subscription') {
            return [
                'company_name' => 'Company name',
                'plan_name' => 'Plan name',
                'amount' => 'Amount',
                'billing_period' => 'Billing period',
                'subscription_url' => 'Subscription URL'
            ];
        } elseif (str_contains($name, 'user') || $category === 'user') {
            return [
                'user_name' => 'User name',
                'company_name' => 'Company name',
                'user_email' => 'User email',
                'login_url' => 'Login URL'
            ];
        } elseif (str_contains($name, 'ticket') || $category === 'notification') {
            return [
                'contact_firstname' => 'Contact first name',
                'contact_lastname' => 'Contact last name',
                'ticket_subject' => 'Ticket subject',
                'ticket_department' => 'Ticket department',
                'ticket_priority' => 'Ticket priority',
                'ticket_message' => 'Ticket message',
                'ticket_id' => 'Ticket ID',
                'companyname' => 'Company name',
                'email_signature' => 'Email signature'
            ];
        } else {
            return [
                'user_name' => 'User name',
                'company_name' => 'Company name'
            ];
        }
    }
}
