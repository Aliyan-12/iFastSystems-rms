 <?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProfileController;
use App\Models\Project;
use App\Http\Controllers\SkillController;



// authentication routes
Route::get('/', function () {
    return view('authentication.signin');
 })->name('index');
 Route::get('/login', function () {
    return view('authentication.signin');
 })->name('index');
 Route::get('/signup', function () {
    return view('authentication.signup');
 })->name('signup');

 Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('forgot-password');
 Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('forgot-password.post');
 Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
 Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

 Route::get('/verify-2fa', [AuthController::class, 'show2faForm'])->name('verify-2fa');
 Route::post('/verify-2fa', [AuthController::class, 'verify2fa'])->name('verify-2fa.post');

// Staff routes (public access for now)
Route::get('/staff', [App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
Route::post('/staff/bulk-import', [App\Http\Controllers\StaffController::class, 'bulkImport'])->name('staff.bulk-import');


Route::get('/team', [App\Http\Controllers\TeamController::class, 'index'])->name('team.index');

// Email routes (public access for now)
Route::get('/email', [App\Http\Controllers\EmailController::class, 'index'])->name('email.index');

Route::get('/sites', [App\Http\Controllers\SiteController::class, 'index'])->name('sites.index');
Route::post('/sites/bulk-import', [App\Http\Controllers\SiteController::class, 'bulkImport'])->name('sites.bulk-import');


Route::get('/equipment', [App\Http\Controllers\EquipmentController::class, 'index'])->name('equipment.index');
Route::post('/equipment/bulk-import', [App\Http\Controllers\EquipmentController::class, 'bulkImport'])->name('equipment.bulk-import');
Route::get('/services', [App\Http\Controllers\ServiceController::class, 'index'])->name('services.index');


Route::get('/timetracking', function () {
    return view('timetracking.manage'); 
});

Route::get('/analytics', function () {
    return view('analytics.manage'); 
});



// Client Portal Routes
Route::prefix('portal')->name('portal.')->group(function() {
    // Auth routes
    Route::get('login', [App\Http\Controllers\PortalClientAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [App\Http\Controllers\PortalClientAuthController::class, 'login']);
    Route::post('logout', [App\Http\Controllers\PortalClientAuthController::class, 'logout'])->name('logout');
    
    // Protected routes
    Route::middleware('auth:portal_client')->group(function() {
        Route::get('dashboard', [App\Http\Controllers\PortalClientController::class, 'dashboard'])->name('dashboard');
        Route::get('projects/{project}', [App\Http\Controllers\PortalClientController::class, 'showProject'])->name('project');
    });
});

// backend routes
 // auth actions
 Route::post('/login', [AuthController::class, 'login'])->name('login');
 Route::post('/register', [AuthController::class, 'register'])->name('register');

 Route::middleware('auth')->group(function () {
 Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/how-to', function () {
        return view('how-to.index');
    })->name('how-to.index');
    // Login as user (Admin only)
    Route::post('/login-as/{user}', [AuthController::class, 'loginAs'])->name('login-as');
    Route::post('/logout-as', [AuthController::class, 'logoutAs'])->name('logout-as');
    Route::prefix('dashboard')->group(function () { 
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Dashboard API endpoints for detailed data
    Route::get('/api/projects', [DashboardController::class, 'getProjectsDetails'])->name('dashboard.api.projects');
    Route::get('/api/clients', [DashboardController::class, 'getClientsDetails'])->name('dashboard.api.clients');
    Route::get('/api/users', [DashboardController::class, 'getUsersDetails'])->name('dashboard.api.users');
    Route::get('/api/resources', [DashboardController::class, 'getResourcesDetails'])->name('dashboard.api.resources');
    Route::get('/api/tasks', [DashboardController::class, 'getTasksDetails'])->name('dashboard.api.tasks');
    Route::get('/api/budget', [DashboardController::class, 'getBudgetDetails'])->name('dashboard.api.budget');
    
    // Analytics routes for Resource Manager
    Route::get('/analytics/executive-reports', [DashboardController::class, 'executiveReports'])->name('analytics.executive-reports');
    Route::get('/analytics/resource-heatmap', [DashboardController::class, 'resourceHeatmap'])->name('analytics.resource-heatmap');
    Route::get('/analytics/project-performance', [DashboardController::class, 'projectPerformance'])->name('analytics.project-performance');
    Route::get('/analytics/utilization-matrix', [DashboardController::class, 'utilizationMatrix'])->name('analytics.utilization-matrix');
    
    // Roles
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    // Currency Management (Admin only)
    Route::prefix('currencies')->name('currencies.')->group(function () {
        Route::get('/', [App\Http\Controllers\CurrencyController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\CurrencyController::class, 'store'])->name('store');
        Route::put('/{currency}', [App\Http\Controllers\CurrencyController::class, 'update'])->name('update');
        Route::delete('/{currency}', [App\Http\Controllers\CurrencyController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/set-current', [App\Http\Controllers\CurrencyController::class, 'setCurrent'])->name('set-current');
        Route::patch('/{id}/toggle-status', [App\Http\Controllers\CurrencyController::class, 'toggleStatus'])->name('toggle-status');
        Route::get('/by-country/{countryName}', [App\Http\Controllers\CurrencyController::class, 'getByCountry'])->name('by-country');
    });

    // Subscription Plans Management (Super Admin only)
    Route::prefix('subscription-plans')->name('subscription-plans.')->group(function () {
        Route::get('/', [App\Http\Controllers\SubscriptionPlanController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\SubscriptionPlanController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\SubscriptionPlanController::class, 'store'])->name('store');
        Route::get('/{subscriptionPlan}/edit', [App\Http\Controllers\SubscriptionPlanController::class, 'edit'])->name('edit');
        Route::put('/{subscriptionPlan}', [App\Http\Controllers\SubscriptionPlanController::class, 'update'])->name('update');
        Route::delete('/{subscriptionPlan}', [App\Http\Controllers\SubscriptionPlanController::class, 'destroy'])->name('destroy');
    });

    // Subscription history for Super Admin (per-company plans overview)
    Route::prefix('admin-subscriptions')->name('admin-subscriptions.')->group(function () {
        Route::get('/', [App\Http\Controllers\AdminSubscriptionController::class, 'index'])->name('index');
        Route::get('/{subscription}', [App\Http\Controllers\AdminSubscriptionController::class, 'show'])->name('show');
    });

    // Subscription Settings (Super Admin only)
    Route::prefix('subscription-settings')->name('subscription-settings.')->group(function () {
        Route::get('/', [App\Http\Controllers\SubscriptionSettingController::class, 'index'])->name('index');
        Route::put('/', [App\Http\Controllers\SubscriptionSettingController::class, 'update'])->name('update');
    });

    // Subscriptions (Company)
    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [App\Http\Controllers\SubscriptionController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\SubscriptionController::class, 'store'])->name('store');
        Route::get('/{subscription}', [App\Http\Controllers\SubscriptionController::class, 'show'])->name('show');
        Route::get('/{subscription}/payment', [App\Http\Controllers\SubscriptionController::class, 'payment'])->name('payment');
        Route::post('/{subscription}/cancel', [App\Http\Controllers\SubscriptionController::class, 'cancel'])->name('cancel');
    });

    // Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [App\Http\Controllers\PaymentController::class, 'index'])->name('index');
        Route::get('/{payment}', [App\Http\Controllers\PaymentController::class, 'show'])->name('show');
        Route::post('/{payment}/retry', [App\Http\Controllers\PaymentController::class, 'retry'])->name('retry');
    });

    // Routes that require active subscription (except Super Admin)
    Route::middleware([App\Http\Middleware\RequireActiveSubscription::class])->group(function () {
        // add company
        // add company
        Route::get('/partners', [CompanyController::class, 'partners'])->name('partner');

        // Customer Management
        Route::get('/customers', [CustomerController::class, 'index'])->name('customer');
        Route::post('/customers/store', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{user}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{user}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

        // Client Management (Portal Clients)
        Route::post('portal-clients/import', [App\Http\Controllers\PortalClientManagementController::class, 'import'])->name('portal-clients.import');
        Route::resource('portal-clients', App\Http\Controllers\PortalClientManagementController::class)->names('portal-clients');

        Route::prefix('equipment')->name('equipment.')->group(function () {
        Route::get('/', [App\Http\Controllers\EquipmentController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\EquipmentController::class, 'store'])->name('store');
        Route::get('/{equipment}', [App\Http\Controllers\EquipmentController::class, 'show'])->name('show');
        Route::put('/{equipment}', [App\Http\Controllers\EquipmentController::class, 'update'])->name('update');
        Route::delete('/{equipment}', [App\Http\Controllers\EquipmentController::class, 'destroy'])->name('destroy');
    });

        // Equipment Categories
        Route::prefix('equipment-categories')->name('equipment-categories.')->group(function () {
            Route::post('/', [App\Http\Controllers\EquipmentCategoryController::class, 'store'])->name('store');
            Route::put('/{equipmentCategory}', [App\Http\Controllers\EquipmentCategoryController::class, 'update'])->name('update');
            Route::delete('/{equipmentCategory}', [App\Http\Controllers\EquipmentCategoryController::class, 'destroy'])->name('destroy');
        });

        // Service Categories routes
        Route::prefix('service-categories')->name('service-categories.')->group(function () {
        Route::get('/', [App\Http\Controllers\ServiceCategoryController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\ServiceCategoryController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\ServiceCategoryController::class, 'store'])->name('store');
        Route::get('/{serviceCategory}', [App\Http\Controllers\ServiceCategoryController::class, 'show'])->name('show');
        Route::get('/{serviceCategory}/edit', [App\Http\Controllers\ServiceCategoryController::class, 'edit'])->name('edit');
        Route::put('/{serviceCategory}', [App\Http\Controllers\ServiceCategoryController::class, 'update'])->name('update');
        Route::delete('/{serviceCategory}', [App\Http\Controllers\ServiceCategoryController::class, 'destroy'])->name('destroy');
            Route::get('/{categoryId}/main-services', [App\Http\Controllers\ServiceCategoryController::class, 'getMainServices'])->name('main-services');
        });

        // Parent Services routes
        Route::prefix('parent-services')->name('parent-services.')->group(function () {
        Route::get('/', [App\Http\Controllers\ParentServiceController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\ParentServiceController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\ParentServiceController::class, 'store'])->name('store');
        Route::get('/{parentService}', [App\Http\Controllers\ParentServiceController::class, 'show'])->name('show');
        Route::get('/{parentService}/edit', [App\Http\Controllers\ParentServiceController::class, 'edit'])->name('edit');
        Route::put('/{parentService}', [App\Http\Controllers\ParentServiceController::class, 'update'])->name('update');
        Route::delete('/{parentService}', [App\Http\Controllers\ParentServiceController::class, 'destroy'])->name('destroy');
            Route::get('/category/{categoryId}', [App\Http\Controllers\ParentServiceController::class, 'getByCategory'])->name('by-category');
        });

        // Services routes
        Route::prefix('services')->group(function () {
        Route::get('/', [App\Http\Controllers\ServiceController::class, 'index'])->name('services.index');
        Route::post('/', [App\Http\Controllers\ServiceController::class, 'store'])->name('services.store');
        Route::post('/bulk-upload', [App\Http\Controllers\ServiceController::class, 'bulkStore'])->name('services.bulk-upload');
        Route::get('/template/download', [App\Http\Controllers\ServiceController::class, 'downloadTemplate'])->name('services.template.download');
        Route::get('/create', [App\Http\Controllers\ServiceController::class, 'create'])->name('services.create');
        Route::get('/api/all', [App\Http\Controllers\ServiceController::class, 'getAll'])->name('services.api.all');
        Route::get('/api/equipment', [App\Http\Controllers\ServiceController::class, 'getEquipment'])->name('services.api.equipment');
        Route::get('/{service}', [App\Http\Controllers\ServiceController::class, 'show'])->name('services.show');
        Route::get('/{service}/edit', [App\Http\Controllers\ServiceController::class, 'edit'])->name('services.edit');
        Route::put('/{service}', [App\Http\Controllers\ServiceController::class, 'update'])->name('services.update');
        Route::delete('/{service}', [App\Http\Controllers\ServiceController::class, 'destroy'])->name('services.destroy');
        Route::patch('/{service}/toggle-status', [App\Http\Controllers\ServiceController::class, 'toggleStatus'])->name('services.toggle-status');
            Route::get('/parent-service/{parentServiceId}', [App\Http\Controllers\ServiceController::class, 'getByParentService'])->name('services.by-parent-service');
        });

        // Sites routes
        Route::prefix('sites')->group(function () {
        Route::get('/', [App\Http\Controllers\SiteController::class, 'index'])->name('sites.index');
        Route::get('/create', [App\Http\Controllers\SiteController::class, 'create'])->name('sites.create');
        Route::post('/', [App\Http\Controllers\SiteController::class, 'store'])->name('sites.store');
        Route::get('/api/all', [App\Http\Controllers\SiteController::class, 'getAll'])->name('sites.api.all');
        Route::get('/{site}/edit', [App\Http\Controllers\SiteController::class, 'edit'])->name('sites.edit');
        Route::get('/{site}', [App\Http\Controllers\SiteController::class, 'show'])->name('sites.show');
        Route::put('/{site}', [App\Http\Controllers\SiteController::class, 'update'])->name('sites.update');
        Route::delete('/{site}', [App\Http\Controllers\SiteController::class, 'destroy'])->name('sites.destroy');
        Route::patch('/{site}/toggle-status', [App\Http\Controllers\SiteController::class, 'toggleStatus'])->name('sites.toggle-status');
        Route::delete('/{site}/attachments', [App\Http\Controllers\SiteController::class, 'deleteAttachment'])->name('sites.delete-attachment');
    });

    // Location Management routes
    Route::prefix('location-management')->name('location-management.')->group(function () {
        Route::get('/', [App\Http\Controllers\LocationManagementController::class, 'index'])->name('index');
        Route::get('/countries', [App\Http\Controllers\LocationManagementController::class, 'countries'])->name('countries.index');
        Route::get('/cities', [App\Http\Controllers\LocationManagementController::class, 'cities'])->name('cities.index');
        
        // Country routes
        Route::post('/countries', [App\Http\Controllers\LocationManagementController::class, 'storeCountry'])->name('countries.store');
        Route::post('/countries/import', [App\Http\Controllers\LocationManagementController::class, 'importCountries'])->name('countries.import');
        Route::get('/countries/{country}/cities', [App\Http\Controllers\LocationManagementController::class, 'countryCities'])->name('countries.cities');
        Route::put('/countries/{country}', [App\Http\Controllers\LocationManagementController::class, 'updateCountry'])->name('countries.update');
        Route::delete('/countries/{country}', [App\Http\Controllers\LocationManagementController::class, 'destroyCountry'])->name('countries.destroy');
        
        // City routes
        Route::post('/cities', [App\Http\Controllers\LocationManagementController::class, 'storeCity'])->name('cities.store');
        Route::post('/cities/bulk-import', [App\Http\Controllers\LocationManagementController::class, 'bulkImportCities'])->name('cities.bulk-import');
        Route::post('/cities/{country}/import', [App\Http\Controllers\LocationManagementController::class, 'importCities'])->name('cities.import');
        Route::put('/cities/{city}', [App\Http\Controllers\LocationManagementController::class, 'updateCity'])->name('cities.update');
        Route::delete('/cities/{city}', [App\Http\Controllers\LocationManagementController::class, 'destroyCity'])->name('cities.destroy');
        
        // API routes
        Route::get('/api/countries', [App\Http\Controllers\LocationManagementController::class, 'getCountries'])->name('countries.api');
        Route::get('/api/cities/country/{countryId}', [App\Http\Controllers\LocationManagementController::class, 'getCitiesByCountry'])->name('cities.by-country');
    });

    // Email Settings routes
    Route::prefix('email')->group(function () {
        Route::get('/', [App\Http\Controllers\EmailController::class, 'index'])->name('email.index');
        Route::post('/', [App\Http\Controllers\EmailController::class, 'store'])->name('email.store');
    });
    
    // Email Templates routes
    Route::resource('email-templates', App\Http\Controllers\EmailTemplateController::class);
    Route::get('/email-templates/{emailTemplate}/preview', [App\Http\Controllers\EmailTemplateController::class, 'preview'])->name('email-templates.preview');

    // Notifications routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::get('/all', [App\Http\Controllers\NotificationController::class, 'showAll'])->name('all');
        Route::get('/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('read-all');
    });

        // Resource Managers routes (for RM Head)
        Route::prefix('resource-managers')->group(function () {
            Route::get('/', [App\Http\Controllers\StaffController::class, 'resourceManagersIndex'])->name('resource-managers.index');
            Route::get('/create', [App\Http\Controllers\StaffController::class, 'resourceManagersCreate'])->name('resource-managers.create');
            Route::post('/', [App\Http\Controllers\StaffController::class, 'resourceManagersStore'])->name('resource-managers.store');
        });

        // Staff routes
        Route::prefix('staff')->group(function () {
        Route::get('/', [App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
        Route::get('/create', [App\Http\Controllers\StaffController::class, 'create'])->name('staff.create');
        Route::post('/', [App\Http\Controllers\StaffController::class, 'store'])->name('staff.store');
        Route::get('/{staff}', [App\Http\Controllers\StaffController::class, 'show'])->name('staff.show');
        Route::get('/{staff}/edit', [App\Http\Controllers\StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/{staff}', [App\Http\Controllers\StaffController::class, 'update'])->name('staff.update');
        Route::delete('/{staff}', [App\Http\Controllers\StaffController::class, 'destroy'])->name('staff.destroy');
        Route::patch('/{staff}/toggle-status', [App\Http\Controllers\StaffController::class, 'toggleStatus'])->name('staff.toggle-status');
        Route::patch('/{staff}/update-role', [App\Http\Controllers\StaffController::class, 'updateRole'])->name('staff.update-role');
        Route::get('/api/data', [App\Http\Controllers\StaffController::class, 'getStaffData'])->name('staff.api.data');
        Route::get('/{staff}/teams', [App\Http\Controllers\StaffController::class, 'getAvailableTeams'])->name('staff.teams');
        Route::post('/{staff}/add-to-team', [App\Http\Controllers\StaffController::class, 'addToTeam'])->name('staff.add-to-team');
        Route::post('/assign-team', [App\Http\Controllers\StaffController::class, 'assignTeam'])->name('staff.assign-team');
        Route::post('/{staff}/skills/bulk-approve', [App\Http\Controllers\StaffController::class, 'bulkApproveSkills'])->name('skills.bulk-approve');
        Route::post('/{staff}/skills/bulk-update', [App\Http\Controllers\StaffController::class, 'bulkUpdateSkills'])->name('skills.bulk-update');
        Route::patch('/skills/{id}/approve', [App\Http\Controllers\StaffController::class, 'approveskills'])->name('skills.approve');
        Route::put('/update-skills/{id}', [App\Http\Controllers\SkillController::class, 'updateskills'])->name('skills.custom-update');
        Route::post('/{staff}/reassign-resource-manager', [App\Http\Controllers\StaffController::class, 'reassignResourceManager'])->name('staff.reassign-rm');

    });

        // Team routes
        Route::prefix('teams')->group(function () {
        Route::get('/', [App\Http\Controllers\TeamController::class, 'index'])->name('teams.index');
        Route::get('/create', [App\Http\Controllers\TeamController::class, 'create'])->name('teams.create');
        Route::post('/', [App\Http\Controllers\TeamController::class, 'store'])->name('teams.store');
        Route::get('/{team}', [App\Http\Controllers\TeamController::class, 'show'])->name('teams.show');
        Route::put('/{team}', [App\Http\Controllers\TeamController::class, 'update'])->name('teams.update');
        Route::delete('/{team}', [App\Http\Controllers\TeamController::class, 'destroy'])->name('teams.destroy');
        Route::patch('/{team}/toggle-status', [App\Http\Controllers\TeamController::class, 'toggleStatus'])->name('teams.toggle-status');
        Route::get('/api/staff', [App\Http\Controllers\TeamController::class, 'getStaff'])->name('teams.api.staff');
        Route::get('/{team}/members', [App\Http\Controllers\TeamController::class, 'getTeamMembers'])->name('teams.members');
        Route::post('/{team}/remove-member', [App\Http\Controllers\TeamController::class, 'removeMember'])->name('teams.remove-member');
        Route::post('/{team}/reassign-resource-manager', [App\Http\Controllers\StaffController::class, 'reassignTeamResourceManager'])->name('teams.reassign-rm');
    });

        // Clients routes
        Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/', [App\Http\Controllers\ClientController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\ClientController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\ClientController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [App\Http\Controllers\ClientController::class, 'edit'])->name('edit');
        Route::put('/{user}', [App\Http\Controllers\ClientController::class, 'update'])->name('update');
        Route::delete('/{user}', [App\Http\Controllers\ClientController::class, 'destroy'])->name('destroy');
        Route::get('/{user}/assign-projects', [App\Http\Controllers\ClientController::class, 'assignProjects'])->name('assign-projects');
        Route::post('/{user}/assign-projects', [App\Http\Controllers\ClientController::class, 'storeAssignedProjects'])->name('store-assigned-projects');
    });

        // Projects routes
        Route::prefix('projects')->group(function () {
        Route::get('/', [App\Http\Controllers\ProjectController::class, 'index'])->name('projects.index');
        Route::get('/create', [App\Http\Controllers\ProjectController::class, 'create'])->name('projects.create');
        Route::post('/', [App\Http\Controllers\ProjectController::class, 'store'])->name('projects.store');    
        Route::post('/{project}/duplicate', [App\Http\Controllers\ProjectController::class, 'duplicate'])->name('projects.duplicate');
        // Specific routes must come before generic {project} route
      
        Route::get('/{project}/edit', [App\Http\Controllers\ProjectController::class, 'edit'])->name('projects.edit');
        
        // Work Plan routes
        Route::get('/{project}/work-plan', [App\Http\Controllers\ProjectController::class, 'getWorkPlan'])->name('projects.work-plan');
        Route::post('/{project}/work-plan/tasks', [App\Http\Controllers\ProjectController::class, 'addWorkPlanTask'])->name('projects.work-plan.add-task');
        Route::put('/{project}/work-plan/tasks/{taskIndex}', [App\Http\Controllers\ProjectController::class, 'updateWorkPlanTask'])->name('projects.work-plan.update-task');
        Route::delete('/{project}/work-plan/tasks/{taskIndex}', [App\Http\Controllers\ProjectController::class, 'removeWorkPlanTask'])->name('projects.work-plan.remove-task');
        Route::get('/{project}/task/{taskIndex}', [App\Http\Controllers\ProjectController::class, 'showTask'])->name('projects.task');
        
        // Task action routes - must come after showTask but before generic routes
        Route::post('/{project}/tasks/{taskIndex}/request-unavailability', [App\Http\Controllers\ProjectController::class, 'requestUnavailability'])->name('projects.task.request-unavailability');
        Route::post('/{project}/tasks/{taskIndex}/request-delay', [App\Http\Controllers\ProjectController::class, 'requestDelay'])->name('projects.task.request-delay');
        Route::post('/{project}/tasks/{taskIndex}/respond-unavailability', [App\Http\Controllers\ProjectController::class, 'respondToUnavailability'])->name('projects.task.respond-unavailability');
        Route::post('/{project}/tasks/{taskIndex}/respond-delay', [App\Http\Controllers\ProjectController::class, 'respondToDelay'])->name('projects.task.respond-delay');
        Route::post('/{project}/tasks/{taskIndex}/start', [App\Http\Controllers\ProjectController::class, 'startTask'])->name('projects.task.start');
        Route::post('/{project}/tasks/{taskIndex}/complete', [App\Http\Controllers\ProjectController::class, 'completeTask'])->name('projects.task.complete');
        Route::post('/{project}/tasks/{taskIndex}/stop', [App\Http\Controllers\ProjectController::class, 'stopTask'])->name('projects.task.stop');
        Route::post('/{project}/tasks/{taskIndex}/update-timer', [App\Http\Controllers\ProjectController::class, 'updateTimerElapsed'])->name('projects.task.update-timer')->where('taskIndex', '[0-9]+');
        
        // Start project (for Resource Manager)
        Route::get('/{project}/work-plan', [App\Http\Controllers\ProjectController::class, 'getProjectWorkPlan'])->name('projects.work-plan');
        Route::post('/{project}/check-task-availability', [App\Http\Controllers\ProjectController::class, 'checkTaskAvailability'])->name('projects.check-task-availability');
        Route::post('/{project}/start', [App\Http\Controllers\ProjectController::class, 'startProject'])->name('projects.start');
        
        // Bulk import route - must come before generic {project} route
        Route::post('/{project}/bulk-import-tasks', [App\Http\Controllers\ProjectController::class, 'bulkImportTasks'])->name('projects.bulk-import-tasks');
        // Mark project as finished (close_win -> completed)
        Route::post('/{project}/finish', [App\Http\Controllers\ProjectController::class, 'finish'])->name('projects.finish');
        Route::post('/{project}/reassign-pm', [App\Http\Controllers\ProjectController::class, 'reassignProjectManager'])->name('projects.reassign-pm');
        Route::post('/{project}/reclaim-pm', [App\Http\Controllers\ProjectController::class, 'reclaimProjectManager'])->name('projects.reclaim-pm');
        
        // Quote generation routes - must come before generic {project} route
        Route::get('/{project}/quote', [App\Http\Controllers\ProjectController::class, 'generateQuote'])->name('projects.quote');
        Route::get('/{project}/quote/download', [App\Http\Controllers\ProjectController::class, 'downloadQuote'])->name('projects.quote.download');
        
        // Generic routes (must come last)
        Route::get('/{project}', [App\Http\Controllers\ProjectController::class, 'show'])->name('projects.show');
        Route::put('/{project}', [App\Http\Controllers\ProjectController::class, 'update'])->name('projects.update');
            Route::delete('/{project}', [App\Http\Controllers\ProjectController::class, 'destroy'])->name('projects.destroy');
        });

        // Activity Calendar routes
        Route::prefix('activity-calendar')->group(function () {
            Route::get('/', [App\Http\Controllers\ActivityCalendarController::class, 'index'])->name('activity-calendar.index');
            Route::get('/tasks', [App\Http\Controllers\ActivityCalendarController::class, 'getTasks'])->name('activity-calendar.tasks');
        });
    }); // End RequireActiveSubscription middleware group

}); // Closes dashboard prefix

}); // Closes auth middleware from line 55

// Test route outside dashboard
Route::get('/test-quote-direct', function() {
    return response()->json(['message' => 'Direct quote route is working!', 'timestamp' => now()]);
})->name('test-quote-direct');

// Test bulk import route
Route::post('/test-bulk-import', function() {
    return response()->json(['message' => 'Bulk import test route is working!', 'timestamp' => now()]);
})->name('test-bulk-import');

// Profile routes
Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
Route::post('/profile', [ProfileController::class, 'store'])->name('profile.store');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::post('/profile/update', [ProfileController::class, 'updateProfile'])->name('profile.update.legacy');
Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
Route::post('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');



// Revolut Webhook (no auth required)
Route::post('/webhooks/revolut', [App\Http\Controllers\RevolutWebhookController::class, 'handle'])->name('webhooks.revolut');

Route::middleware(['auth'])->group(function () {
    // Bulk save from the Skills tab
    Route::post('/profile/skills', [ProfileController::class, 'saveSkills'])->name('profile.skills.store');
    
    // Delete individual skill
    Route::post('/profile/skills/delete', [ProfileController::class, 'deleteSkill'])->name('profile.skills.delete');

    // Optional: full CRUD if you want stand-alone screens too
    Route::resource('skills', SkillController::class);
});



Route::middleware(['auth'])->group(function () {
    // Skills AJAX endpoints
    Route::get('/profile/skills/parent-services/{categoryId}', [ProfileController::class, 'parentServicesForCategory'])
        ->name('profile.skills.parent-services');
    Route::get('/profile/skills/services/{parentServiceId}', [ProfileController::class, 'servicesForParentService'])
        ->name('profile.skills.services');
    Route::get('/profile/skills/equipments/{categoryId}', [ProfileController::class, 'equipmentsForCategory'])
        ->name('profile.skills.equipments');
    Route::get('/profile/skills/services-for-equipment/{equipment}', [ProfileController::class, 'servicesForEquipment'])
        ->name('profile.skills.services-for-equipment');
    
    // Equipment AJAX endpoints for services
    Route::get('/dashboard/equipments/category/{categoryId}', [App\Http\Controllers\EquipmentController::class, 'getByCategory'])
        ->name('equipments.by-category');
    Route::get('/dashboard/equipments/{equipment}', [App\Http\Controllers\EquipmentController::class, 'getDetails'])
        ->name('equipments.details');
    
    // Users with skills endpoint
    Route::post('/dashboard/users/with-skills', [App\Http\Controllers\UserController::class, 'getUsersWithSkills'])
        ->name('users.with-skills');
    
    // Distance calculation endpoints
    Route::prefix('dashboard/distance')->name('distance.')->group(function () {
        Route::post('/calculate-distances', [App\Http\Controllers\DistanceController::class, 'calculateDistances'])
            ->name('calculate-distances');
        Route::post('/calculate-distance', [App\Http\Controllers\DistanceController::class, 'calculateDistance'])
            ->name('calculate-distance');
        Route::get('/api-status', [App\Http\Controllers\DistanceController::class, 'getApiStatus'])
            ->name('api-status');
        Route::get('/test', [App\Http\Controllers\DistanceController::class, 'testDistanceCalculation'])
            ->name('test');
        Route::get('/debug-coordinates', [App\Http\Controllers\DistanceController::class, 'debugCoordinates'])
            ->name('debug-coordinates');
    });
    
    // Coordinate debugging routes
    Route::prefix('dashboard/coordinates')->name('coordinates.')->group(function () {
        Route::get('/check', [App\Http\Controllers\CoordinateDebugController::class, 'checkCoordinates'])
            ->name('check');
        Route::post('/fix', [App\Http\Controllers\CoordinateDebugController::class, 'fixInvalidCoordinates'])
            ->name('fix');
    });
});