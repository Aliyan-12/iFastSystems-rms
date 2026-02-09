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

            <li class="sidebar-menu-group-title">Configuration</li>
            <li class="{{ request()->routeIs('customer') ? 'active' : '' }}">
                <a href="{{ route('customer') }}">
                    <iconify-icon icon="solar:users-group-rounded-outline" class="menu-icon"></iconify-icon>
                    <span>Clients</span>
                </a>
            </li>


            <li class="{{ request()->routeIs('location-management.*') ? 'active' : '' }}">
                <a href="{{ route('location-management.countries.index') }}">
                    <iconify-icon icon="mdi:account-group-outline" class="menu-icon"></iconify-icon>
                    <span>Location Management</span>
                </a>
            </li>




            <li class="{{ request()->routeIs('currencies.*') ? 'active' : '' }}">
                <a href="{{ route('currencies.index') }}">
                    <iconify-icon icon="mdi:currency-usd" class="menu-icon"></iconify-icon>
                    <span>Currency</span>
                </a>
            </li>

            @if(auth()->user()->hasRole('super-admin'))
            <li class="dropdown {{ request()->routeIs('subscription-plans.*') || request()->routeIs('subscription-settings.*') || request()->routeIs('admin-subscriptions.*') ? 'active' : '' }}">
                <a>
                    <iconify-icon icon="mdi:credit-card-outline" class="menu-icon"></iconify-icon>
                    <span>Subscriptions</span>
                </a>
                <ul class="sidebar-submenu">
                    <li class="{{ request()->routeIs('subscription-plans.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription-plans.index') }}">
                            <i class="ri-circle-fill circle-icon text-primary-600 w-auto"></i>
                            Plans
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('subscription-settings.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription-settings.index') }}">
                            <i class="ri-circle-fill circle-icon text-info-600 w-auto"></i>
                            Settings
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin-subscriptions.*') ? 'active' : '' }}">
                        <a href="{{ route('admin-subscriptions.index') }}">
                            <i class="ri-circle-fill circle-icon text-success-600 w-auto"></i>
                            History
                        </a>
                    </li>
                </ul>
            </li>
            @endif






            {{-- <li class="{{ request()->routeIs('location-management.*') ? 'active' : '' }}">
                <a href="{{ route('location-management.index') }}">
                    <iconify-icon icon="solar:map-point-outline" class="menu-icon"></iconify-icon>
                    <span>Location Management</span>
                </a>
            </li>
            <li class="{{ request()->routeIs('location-management.countries.*') ? 'active' : '' }}">
                <a href="{{ route('location-management.countries.index') }}">
                    <iconify-icon icon="solar:globe-outline" class="menu-icon"></iconify-icon>
                    <span>Manage Countries</span>
                </a>
            </li>
            <li class="{{ request()->routeIs('location-management.cities.*') ? 'active' : '' }}">
                <a href="{{ route('location-management.cities.index') }}">
                    <iconify-icon icon="solar:buildings-outline" class="menu-icon"></iconify-icon>
                    <span>Manage Cities</span>
                </a>
            </li> --}}
            @can('manage email')
            <li class="{{ request()->routeIs('email.*') ? 'active' : '' }}">
                <a href="{{ route('email.index') }}">
                    <iconify-icon icon="mage:email" class="menu-icon"></iconify-icon>
                    <span>Email</span>
                </a>
            </li>
            @endcan
            
            <!-- @can('manage permissions')
            <li class="{{ request()->routeIs('roles.*') ? 'active' : '' }}">
                <a href="{{ route('roles.index') }}">
                    <iconify-icon icon="solar:shield-user-outline" class="menu-icon"></iconify-icon>
                    <span>Role & Permission</span>
                </a>
            </li>
            @endcan -->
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