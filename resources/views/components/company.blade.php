<aside class="sidebar">
    <button type="button" class="sidebar-close-btn">
        <iconify-icon icon="radix-icons:cross-2"></iconify-icon>
    </button>
    <div>
        <a href="{{ route('index') }}" class="sidebar-logo">
            <img src="{{ asset('assets/images/logo.png') }}" alt="site logo" class="light-logo">
            <img src="{{ asset('assets/images/logo-light.png') }}" alt="site logo" class="dark-logo">
            <img src="{{ asset('assets/images/logo-icon.png') }}" alt="site logo" class="logo-icon">
        </a>
    </div>
    <div class="sidebar-menu-area">
        <ul class="sidebar-menu" id="sidebar-menu">
            @php
                $user = auth()->user();
                $hasActiveSubscription = false;
                if ($user && $user->company) {
                    $hasActiveSubscription = $user->company->hasActiveSubscription();
                }
            @endphp
            
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="menu-icon"></iconify-icon>
                    <span>Dashboard</span>
                </a>
            </li>
            
            @if($hasActiveSubscription || auth()->user()->hasRole('super-admin'))
            <li class="sidebar-menu-group-title">Configuration</li>
            @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('Project Manager') || auth()->user()->hasRole('Project Manager Head'))
            <li class="{{ request()->routeIs('equipment.*') ? 'active' : '' }}">
                <a href="{{ route('equipment.index') }}">
                    <iconify-icon icon="mdi:tools" class="menu-icon"></iconify-icon>
                    <span>Equipments</span>
                </a>
            </li>
            <li class="dropdown {{ request()->routeIs('services.*') || request()->routeIs('service-categories.*') || request()->routeIs('parent-services.*') ? 'active' : '' }}">
                <a>
                    <iconify-icon icon="fluent:clipboard-task-list-20-regular" class="menu-icon"></iconify-icon>
                    <span>Services</span>
                </a>
                <ul class="sidebar-submenu">
                    <li class="{{ request()->routeIs('service-categories.*') ? 'active' : '' }}">
                        <a href="{{ route('service-categories.index') }}"><i
                                class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>Service Categories</a>
                    </li>
                    <li class="{{ request()->routeIs('parent-services.*') ? 'active' : '' }}">
                        <a href="{{ route('parent-services.index') }}"><i
                                class="ri-circle-fill circle-icon text-info-600 w-auto"></i>Add Services</a>
                    </li>
                    <li class="{{ request()->routeIs('services.*') ? 'active' : '' }}">
                        <a href="{{ route('services.index') }}"><i
                                class="ri-circle-fill circle-icon text-success-600 w-auto"></i>Add Sub-Services</a>
                    </li>
                </ul>
            </li>
          
            <li class="dropdown {{ request()->routeIs('staff.*') || request()->routeIs('teams.*') ? 'active' : '' }}">
                <a>
                    <iconify-icon icon="mdi:account-group-outline" class="menu-icon"></iconify-icon>
                    <span>Resource </span>
                </a>
                <ul class="sidebar-submenu">
                    <li class="{{ request()->routeIs('staff.*') ? 'active' : '' }}">
                        <a href="{{ route('staff.index') }}"><i
                                class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>Staff</a>
                    </li>
                  
                 <li class="{{ request()->routeIs('teams.*') ? 'active' : '' }}">
                        <a href="{{ route('teams.index') }}"><i
                                class="ri-circle-fill circle-icon text-warning-main w-auto"></i> Team</a>
                    </li>
                   
                </ul>
            </li>
            
            @endif
            @endif
            
            <li class="sidebar-menu-group-title">Others</li>
            
            @if(auth()->user()->hasRole('super-admin'))
            <li class="dropdown {{ request()->routeIs('subscription-plans.*') || request()->routeIs('subscription-settings.*') ? 'active' : '' }}">
                <a>
                    <iconify-icon icon="mdi:credit-card-outline" class="menu-icon"></iconify-icon>
                    <span>Subscriptions</span>
                </a>
                <ul class="sidebar-submenu">
                    <li class="{{ request()->routeIs('subscription-plans.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription-plans.index') }}"><i
                                class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>Plans</a>
                    </li>
                    <li class="{{ request()->routeIs('subscription-settings.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription-settings.index') }}"><i
                                class="ri-circle-fill circle-icon text-info-600 w-auto"></i>Settings</a>
                    </li>
                    <li class="{{ request()->routeIs('admin-subscriptions.*') ? 'active' : '' }}">
                        <a href="{{ route('admin-subscriptions.index') }}"><i
                                class="ri-circle-fill circle-icon text-success-600 w-auto"></i>History</a>
                    </li>
                </ul>
            </li>
            @endif
            
            @if(auth()->user()->hasRole('admin') && !auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('Project Manager Head'))
            <li class="{{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
                <a href="{{ route('subscriptions.index') }}">
                    <iconify-icon icon="mdi:credit-card-outline" class="menu-icon"></iconify-icon>
                    <span>Subscription</span>
                </a>
            </li>
            @if($hasActiveSubscription)
            <li class="{{ request()->routeIs('payments.*') ? 'active' : '' }}">
                <a href="{{ route('payments.index') }}">
                    <iconify-icon icon="mdi:wallet-outline" class="menu-icon"></iconify-icon>
                    <span>Payments</span>
                </a>
            </li>
            @endif
            @endif
            @if(auth()->user()->hasRole('admin') && !auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('Project Manager Head'))
            @if($hasActiveSubscription)
            <!-- Partners section hidden -->
            <li class="{{ request()->routeIs('partner') ? 'active' : '' }}">
                <a href="{{ route('partner') }}">
                    <iconify-icon icon="solar:users-group-rounded-outline" class="menu-icon"></iconify-icon>
                    <span>Partners</span>
                </a>
            </li>
    
            <li class="{{ request()->routeIs('portal-clients.*') ? 'active' : '' }}">
                <a href="{{ route('portal-clients.index') }}">
                    <iconify-icon icon="mdi:account-star-outline" class="menu-icon"></iconify-icon>
                    <span>Clients</span>
                </a>
            </li>
           
            @endif
            
            @endif
            
            @if($hasActiveSubscription || auth()->user()->hasRole('super-admin'))
            <li class="{{ request()->routeIs('sites.*') ? 'active' : '' }}">
                <a href="{{ route('sites.index') }}">
                    <iconify-icon icon="mdi:map-marker-outline" class="menu-icon"></iconify-icon>
                    <span>Site/Location</span>
                </a>
            </li>
            <li class="{{ request()->routeIs('projects.*') ? 'active' : '' }}">
                <a href="{{ route('projects.index') }}">
                    <iconify-icon icon="mdi:folder-multiple-outline" class="menu-icon"></iconify-icon>
                    <span>Projects</span>
                </a>
            </li>
            @endif
          
           
            <!-- <li class="{{ request()->is('analytics*') ? 'active' : '' }}">
                <a href="{{ url('analytics') }}">
                    <iconify-icon icon="mdi:chart-line" class="menu-icon"></iconify-icon>
                    <span>Analytics</span>
                </a>
            </li> -->
            
            <li class="{{ request()->is('profile.show*') ? 'active' : '' }}">
                <a href="{{ route('profile.show') }}">
                    <iconify-icon icon="mdi:cog-outline" class="menu-icon"></iconify-icon>
                    <span>Setting</span>
                </a>
            </li>
            <li class="{{ request()->routeIs('how-to.*') ? 'active' : '' }}">
                <a href="{{ route('how-to.index') }}">
                    <iconify-icon icon="mdi:help-circle-outline" class="menu-icon"></iconify-icon>
                    <span>How to Use</span>
                </a>
            </li>
           
            
            @if(auth()->user()->hasRole('admin') && !auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('Project Manager Head'))
                @if($hasActiveSubscription)
                <li class="{{ request()->routeIs('email-templates.*') ? 'active' : '' }}">
                    <a href="{{ route('email-templates.index') }}">
                        <iconify-icon icon="mage:email" class="menu-icon"></iconify-icon>
                        <span>Email Templates</span>
                    </a>
                </li>
                @endif
            @endif
            <li>
                <form method="POST" action="{{ route('logout') }}" class="d-inline w-100">
                    @csrf
                    <button type="submit" class=" text-start border-0 bg-transparent px-3 py-3 d-flex align-items-center gap-3" style="cursor: pointer; color: inherit; text-decoration: none;">
                        <iconify-icon icon="ri:logout-box-r-line" class="menu-icon"></iconify-icon>
                        <span>Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</aside>