<div class="navbar-header">
    <div class="row align-items-center justify-content-between">
        <div class="col-auto">
            <div class="d-flex flex-wrap align-items-center gap-4">
                <button type="button" class="sidebar-toggle">
                    <iconify-icon icon="heroicons:bars-3-solid" class="icon text-2xl non-active"></iconify-icon>
                    <iconify-icon icon="iconoir:arrow-right" class="icon text-2xl active"></iconify-icon>
                </button>
                <button type="button" class="sidebar-mobile-toggle">
                    <iconify-icon icon="heroicons:bars-3-solid" class="icon text-2xl"></iconify-icon>
                </button>
            </div>
        </div>
        <div class="col-auto">
            <div class="d-flex flex-wrap align-items-center gap-3">
                @php
                    $user = Auth::guard('portal_client')->user();
                    $initials = $user ? strtoupper(substr($user->name, 0, 2)) : 'CL';
                @endphp
                <div class="dropdown">
                    <button class="d-flex justify-content-center align-items-center rounded-circle" type="button" data-bs-toggle="dropdown">
                        @if($user && $user->profile_image)
                            <img src="{{ asset('storage/'.$user->profile_image) }}" class="w-40-px h-40-px rounded-circle object-fit-cover" alt="User">
                        @else
                            <div class="w-40-px h-40-px d-flex align-items-center justify-content-center rounded-circle text-white"
                                 style="background: linear-gradient(135deg, #5FDEFF, #3BC8FF);">
                                {{ $initials }}
                            </div>
                        @endif
                    </button>
                    <div class="dropdown-menu to-top dropdown-menu-sm">
                        <div class="py-12 px-16 radius-8 bg-primary-50 mb-16 d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="text-lg text-primary-light fw-semibold mb-2">{{ $user->name ?? 'Client' }}</h6>
                                <span class="text-secondary-light fw-medium text-sm">{{ $user->email ?? '' }}</span>
                            </div>
                        </div>
                        <ul class="to-top-list">
                            <li>
                                <form method="POST" action="{{ route('portal.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-black px-0 py-8 hover-bg-transparent hover-text-danger d-flex align-items-center gap-3">
                                        <iconify-icon icon="lucide:power" class="icon text-xl"></iconify-icon>
                                        Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
