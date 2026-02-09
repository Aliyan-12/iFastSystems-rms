<!DOCTYPE html>
<html lang="en" data-theme="light">
<x-head />
<script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
<body>
    <x-portal-sidebar />
    <main class="dashboard-main">
        <x-portal-navbar />
        <div class="dashboard-main-body">
            <x-breadcrumb title='{{ isset($title) ? $title : "" }}' subTitle='{{ isset($subTitle) ? $subTitle : "" }}' />
            <x-global-alerts />
            @yield('content')
        </div>
        <x-footer />
    </main>
    <x-script script='{!! isset($script) ? $script : "" !!}' />
</body>
</html>
