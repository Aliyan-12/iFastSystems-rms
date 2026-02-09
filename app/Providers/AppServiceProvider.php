<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\Project;
use App\Models\Team;
use App\Models\Milestone;
use App\Models\ResourceAllocation;
use App\Models\TimeLog;
use App\Models\AvailabilityCalendar;
use App\Models\Rate;
use App\Models\Dependency;
use App\Models\ReschedulingLog;
use App\Models\EmailSetting;
use App\Models\Staff;
use App\Observers\AuditLogObserver;
use App\Policies\EmailSettingPolicy;
use App\Policies\StaffPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register policies
        Gate::policy(EmailSetting::class, EmailSettingPolicy::class);
        Gate::policy(Staff::class, StaffPolicy::class);

        // Explicit route model binding for User model with 'user' parameter
        Route::bind('user', function ($value) {
            return User::findOrFail($value);
        });

        // Explicit route model binding for Project model with 'project' parameter
        Route::bind('project', function ($value) {
            return Project::findOrFail($value);
        });

        // Register currency helper as Blade directive
        Blade::directive('currency', function ($expression) {
            return "<?php echo App\Helpers\CurrencyHelper::symbol(); ?>";
        });

        // Share subTitle globally based on user role - always override with role-based value
        View::composer('*', function ($view) {
            $subTitle = '';
            $pageDescription = '';
            
            if (Auth::check()) {
                $user = Auth::user();
                $role = $user->roles ? $user->roles->first() : null;
                $roleName = $role ? strtolower($role->name) : '';
                
                // Set subTitle based on user role
                switch ($roleName) {
                    case 'super-admin':
                        $subTitle = 'Super Admin Dashboard';
                        break;
                    case 'admin':
                        $subTitle = 'Admin Dashboard';
                        break;
                    case 'project manager':
                        $subTitle = 'Project Manager Dashboard';
                        break;
                    case 'resource manager':
                        $subTitle = 'Resource Manager Dashboard';
                        break;
                    case 'rm head':
                        $subTitle = 'RM Head Dashboard';
                        break;
                    case 'team':
                        $subTitle = 'Team Member Dashboard';
                        break;
                    default:
                        $subTitle = 'Dashboard';
                        break;
                }
            } else {
                $subTitle = 'Welcome';
            }
            
            // Set page description based on route
            $routeName = null;
            if (request()->route()) {
                $routeName = request()->route()->getName();
            }
            
            $descriptions = [
                // Dashboard
                'dashboard' => 'Overview of all key metrics, projects, tasks, and resources. Monitor performance and track progress.',
                
                // Equipment Management
                'equipment.index' => 'Step 1: Add equipment categories first (left side). Step 2: Then add equipment items (right side) by selecting a category.',
                
                // Projects
                'projects.index' => 'Workflow: Create project → Add work plan → Assign resources → Track progress → Complete tasks. Use search and filters to find projects.',
                'projects.create' => 'Steps: Enter project details → Select services → Create work plan → Assign resources → Set budget → Save project.',
                'projects.show' => 'View project details, work plan, assigned resources, and timeline. Edit tasks, track progress, and manage resources.',
                'projects.edit' => 'Update project information, modify work plan, change resource assignments, and adjust budget.',
                
                // Staff Management
                'staff.index' => 'Workflow: Add staff members → Assign roles → Set hourly rates → Assign to projects. Search and filter to manage team.',
                'staff.create' => 'Add new staff member: Enter details → Assign role → Set permissions → Set hourly rate → Save.',
                
                // Services
                'services.index' => 'Workflow: Create service category → Add parent service → Add sub-services → Assign equipment. Organize your service offerings.',
                'service-categories.index' => 'Step 1: Create service categories to organize services. Categories help group related services together.',
                'parent-services.index' => 'Step 2: Add parent services under categories. These are main service types that contain sub-services.',
                
                // Sites/Locations
                'sites.index' => 'Manage work locations and sites. Add sites where work is performed, set addresses, and mark active/inactive.',
                
                // Clients/Customers
                'clients.index' => 'Workflow: Add clients → Assign projects → Track client projects → Manage relationships. View all client information.',
                'customer' => 'Manage partners and client companies. Add companies, assign users, and track their projects.',
                
                // Email Templates
                'email-templates.index' => 'Workflow: View templates → Customize company templates → Preview → Use in notifications. Company templates override global ones.',
                'email-templates.create' => 'Create new email template: Enter name → Set subject → Write body → Add variables → Save. Or clone from global template.',
                'email-templates.edit' => 'Edit existing template: Modify subject, body, or variables. Changes apply to all emails using this template.',
                
                // Subscriptions
                'subscriptions.index' => 'Workflow: View current plan → Select new plan → Choose billing period → Enter user count → Subscribe. Manage your subscription.',
                'subscription-plans.index' => 'Manage subscription plans: Create plans → Set pricing → Configure user limits → Set discounts → Activate plans.',
                'admin-subscriptions.index' => 'View all company subscriptions: Track plans → Monitor billing → View history → Manage subscriptions.',
                'subscription-settings.index' => 'Configure subscription settings: Set pricing → Configure billing → Manage plan features → Update settings.',
                
                // Payments
                'payments.index' => 'View payment history: See all transactions → Filter by status → View details → Retry failed payments.',
                
                // Time Tracking
                'timetracking.manage' => 'Workflow: Select task → Start timer → Work on task → Stop timer → Log hours. Track time spent on each task.',
                
                // Analytics
                'analytics.manage' => 'View comprehensive reports: Project performance → Resource utilization → Budget analysis → Completion rates.',
                'analytics.executive-reports' => 'Executive dashboard: High-level metrics → Project summaries → Resource overview → Financial insights.',
                'analytics.project-performance' => 'Analyze project performance: Budget vs actual → Timeline analysis → Resource efficiency → Success metrics.',
                'analytics.utilization-matrix' => 'Resource utilization analysis: View resource allocation → Identify bottlenecks → Optimize assignments.',
                'analytics.resource-heatmap' => 'Visual resource heatmap: See resource availability → Plan assignments → Avoid over-allocation.',
                
                // Roles & Access
                'roles.index' => 'Manage roles and permissions: Create roles → Assign permissions → Assign to users → Control access levels.',
                
                // Currencies
                'currencies.index' => 'Manage currencies: Add currencies → Set exchange rates → Set default currency → Use in pricing.',
                
                // Notifications
                'notifications.index' => 'View all notifications: See project updates → Task assignments → Status changes → System alerts.',
                
                // Profile
                'profile.show' => 'Manage your profile: Update personal info → Change password → Update preferences → Manage account settings.',
            ];
            
            $pageDescription = $routeName ? ($descriptions[$routeName] ?? '') : '';
            
            // Always set role-based subTitle, overriding any manual values
            $view->with('subTitle', $subTitle);
            $view->with('pageDescription', $pageDescription);
        });
    }
}
