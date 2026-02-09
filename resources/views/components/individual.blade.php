<aside class="sidebar">
    <button type="button" class="sidebar-close-btn">
        <iconify-icon icon="radix-icons:cross-2"></iconify-icon>
    </button>
    <div>
           <a href="#" class="sidebar-logo">
            <img src="{{ asset('assets/images/logo.png') }}" alt="site logo" class="light-logo">
            <img src="{{ asset('assets/images/logo-light.png') }}" alt="site logo" class="dark-logo">
            <img src="{{ asset('assets/images/logo-icon.png') }}" alt="site logo" class="logo-icon">
        </a>
    </div>
    <div class="sidebar-menu-area">
        <ul class="sidebar-menu" id="sidebar-menu">
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="menu-icon"></iconify-icon>
                    <span>Dashboard</span>
                </a>
            </li>

            @if(auth()->check() && auth()->user()->hasRole('Resource Manager'))
            <li class="dropdown {{ request()->routeIs('staff.*') || request()->routeIs('teams.*') ? 'active' : '' }}">
                <a>
                    <iconify-icon icon="mdi:account-group-outline" class="menu-icon"></iconify-icon>
                    <span>Manage Team</span>
                </a>
                <ul class="sidebar-submenu">
                    {{-- Staff/Resources - All Resource Managers can see this --}}
                    <li class="{{ request()->routeIs('staff.*') ? 'active' : '' }}">
                        <a href="{{ route('staff.index') }}">
                            <i class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>Staff
                        </a>
                    </li>

                    {{-- Teams - All Resource Managers can see this --}}
                    <li class="{{ request()->routeIs('teams.*') ? 'active' : '' }}">
                        <a href="{{ route('teams.index') }}">
                            <i class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>Teams
                        </a>
                    </li>
                </ul>
            </li>
            @endif
            
            {{-- Projects for Resource Manager, Tasks for Team --}}
            @if(auth()->check() && (auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('Team')))
            <li class="{{ request()->routeIs('projects.*') ? 'active' : '' }}">
                <a href="{{ route('projects.index') }}">
                    @if(auth()->user()->hasRole('Team'))
                    <iconify-icon icon="mdi:clipboard-list-outline" class="menu-icon"></iconify-icon>
                    <span>Tasks</span>
                    @else
                    <iconify-icon icon="mdi:folder-multiple-outline" class="menu-icon"></iconify-icon>
                    <span>Projects</span>
                    @endif
                </a>
            </li>
            @endif


            {{-- Activity Calendar for Team and Resource Manager roles --}}
            @if(auth()->check() &&  auth()->user()->hasRole('Team'))
            <li class="{{ request()->routeIs('activity-calendar.*') ? 'active' : '' }}">
                <a href="{{ route('activity-calendar.index') }}">
                    <iconify-icon icon="mdi:calendar-month-outline" class="menu-icon"></iconify-icon>
                    <span>Activity Calendar</span>
                </a>
            </li>
            @endif

          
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