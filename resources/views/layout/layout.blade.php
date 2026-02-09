<!DOCTYPE html>
<html lang="en" data-theme="light">

<x-head />
<!-- Add this in your layout file -->
<script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>

<body>

    <!-- ..::  header area start ::.. -->
    @if(auth()->check())
    @php
    $user = auth()->user();
    $roleName = strtolower($user->roles->first()?->name ?? '');
    $shouldShowIndividual = in_array($roleName, ['team', 'resource manager']);
    $shouldShowProjectManager = in_array($roleName, ['project manager', 'project manager head']);
    $shouldShowRmHead = $roleName === 'rm head';
    @endphp

    @if($shouldShowRmHead)
    <x-rm-head />
    @elseif($shouldShowIndividual)
    <x-individual />
    @elseif($user->type === 'company' || $shouldShowProjectManager)
    <x-company />
    @elseif($user->type === 'individual')
    <x-individual />
    @elseif($user->type === 'partner')
    <x-partner />
    @else
    <x-sidebar />
    @endif
    @else
    <x-sidebar />
    @endif


    <!-- ..::  header area end ::.. -->

    <main class="dashboard-main">

        <!-- ..::  navbar start ::.. -->
        <x-navbar />
        <!-- ..::  navbar end ::.. -->
        <div class="dashboard-main-body">

            <!-- ..::  breadcrumb  start ::.. -->
            <x-breadcrumb title='{{ isset($title) ? $title : "" }}'
                subTitle='{{ isset($subTitle) ? $subTitle : "" }}' />
            <!-- ..::  header area end ::.. -->
            <x-global-alerts />
            
            {{-- Impersonation Banner --}}
            @if(session()->has('impersonating'))
            <div class="alert alert-warning alert-dismissible fade show radius-8 mx-24 mb-16" role="alert" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); border: none; color: #fff;">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:account-switch" class="fs-4"></iconify-icon>
                        <div>
                            <strong>You are logged in as:</strong> {{ auth()->user()->name }} ({{ auth()->user()->email }})
                            <br>
                            <small>Impersonated by: {{ session('impersonated_by') }}</small>
                        </div>
                    </div>
                    <form action="{{ route('logout-as') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light">
                            <iconify-icon icon="mdi:logout" class="me-1"></iconify-icon>
                            Return to Admin Account
                        </button>
                    </form>
                </div>
            </div>
            @endif
            
            @yield('content')

        </div>
        <!-- ..::  footer  start ::.. -->
        <x-footer />
        <!-- ..::  footer area end ::.. -->

    </main>

    <!-- ..::  scripts  start ::.. -->
    <x-script script='{!! isset($script) ? $script : "" !!}' />
    <!-- ..::  scripts  end ::.. -->

</body>

</html>