@if(!request()->ajax())
    @extends('layout.layout')
    @section('content')
@endif

@php
    $title = 'Resource Heatmap';
    $subTitle = 'Dashboards & Analytics (Advanced)';
    $selectedPeriod = $period ?? request('period', 'day');
    $viewMode = request('view_mode', 'month'); // 'month' = date-wise for one month, 'year' = month-wise for full year
    $selectedMonth = request('month', now()->month);
    $selectedYear = request('year', now()->year);
    $isAjax = request()->ajax();
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
        7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    $currentYear = (int) now()->year;
    $years = range($currentYear - 2, $currentYear + 1);
@endphp

<div class="{{ $isAjax ? '' : 'row gy-4' }}">
    <div class="col-12">
        <div class="card radius-12 border-0 shadow-none mb-0">
            @if(!$isAjax)
            <div class="card-header p-24 border-bottom bg-white">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <h5 class="mb-0 fw-bold">Resource Heatmap</h5>
                        <p class="text-muted mb-0 text-sm">Visual resource heatmap: See resource availability → Plan assignments → Avoid over-allocation.</p>
                    </div>
                    <form method="GET" action="{{ route('analytics.resource-heatmap') }}" id="heatmapFilterForm" class="d-flex flex-wrap align-items-end gap-3">
                        <input type="hidden" name="view_mode" id="heatmapViewMode" value="{{ $viewMode }}">
                        <input type="hidden" name="month" id="heatmapMonth" value="{{ $selectedMonth }}">
                        <input type="hidden" name="year" id="heatmapYear" value="{{ $selectedYear }}">

                        <div style="min-width: 160px;">
                            <label class="form-label small text-secondary-light mb-0">View</label>
                            <select class="form-select form-select-sm fw-medium text-sm" id="heatmapViewSelect">
                                <option value="month" {{ $viewMode === 'month' ? 'selected' : '' }}>Month (date-wise)</option>
                                <option value="year" {{ $viewMode === 'year' ? 'selected' : '' }}>Full Year (date-wise)</option>
                            </select>
                        </div>

                        <div id="heatmapMonthWrap" style="min-width: 150px;" class="{{ $viewMode === 'year' ? 'd-none' : '' }}">
                            <label class="form-label small text-secondary-light mb-0">Month</label>
                            <select class="form-select form-select-sm fw-medium text-sm" id="heatmapMonthSelect">
                                @foreach($months as $num => $label)
                                <option value="{{ $num }}" {{ (int)$selectedMonth === $num ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="min-width: 110px;">
                            <label class="form-label small text-secondary-light mb-0">Year</label>
                            <select class="form-select form-select-sm fw-medium text-sm" id="heatmapYearSelect">
                                @foreach($years as $y)
                                <option value="{{ $y }}" {{ (int)$selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-600 btn-sm px-4 d-flex align-items-center gap-2 radius-8">
                                <iconify-icon icon="lucide:filter" class="text-lg"></iconify-icon> <span>Apply</span>
                            </button>
                            <a href="{{ route('analytics.resource-heatmap') }}" class="btn btn-outline-secondary btn-sm px-3 d-flex align-items-center radius-8" title="Reset">
                                <iconify-icon icon="lucide:rotate-ccw" class="text-lg"></iconify-icon>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            @else
            <div class="p-20 border-bottom bg-white">
                <form method="GET" action="{{ route('analytics.resource-heatmap') }}" id="heatmapFilterForm" class="d-flex flex-wrap align-items-end gap-3">
                    <input type="hidden" name="view_mode" id="heatmapViewMode" value="{{ $viewMode }}">
                    <input type="hidden" name="month" id="heatmapMonth" value="{{ $selectedMonth }}">
                    <input type="hidden" name="year" id="heatmapYear" value="{{ $selectedYear }}">
                    <div style="min-width: 160px;">
                        <label class="form-label small text-secondary-light mb-0">View</label>
                        <select class="form-select form-select-sm fw-medium text-sm" id="heatmapViewSelect">
                            <option value="month" {{ $viewMode === 'month' ? 'selected' : '' }}>Month (date-wise)</option>
                            <option value="year" {{ $viewMode === 'year' ? 'selected' : '' }}>Full Year (date-wise)</option>
                        </select>
                    </div>
                    <div id="heatmapMonthWrap" style="min-width: 150px;" class="{{ $viewMode === 'year' ? 'd-none' : '' }}">
                        <label class="form-label small text-secondary-light mb-0">Month</label>
                        <select class="form-select form-select-sm fw-medium text-sm" id="heatmapMonthSelect">
                            @foreach($months as $num => $label)
                            <option value="{{ $num }}" {{ (int)$selectedMonth === $num ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 110px;">
                        <label class="form-label small text-secondary-light mb-0">Year</label>
                        <select class="form-select form-select-sm fw-medium text-sm" id="heatmapYearSelect">
                            @foreach($years as $y)
                            <option value="{{ $y }}" {{ (int)$selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary-600 btn-sm px-4">Apply</button>
                        <a href="{{ route('analytics.resource-heatmap') }}" class="btn btn-outline-secondary btn-sm px-3" title="Reset"><iconify-icon icon="lucide:rotate-ccw"></iconify-icon></a>
                    </div>
                </form>
            </div>
            @endif

            @if(!$isAjax)
                <script>
                (function() {
                    var form = document.getElementById('heatmapFilterForm');
                    var viewSelect = document.getElementById('heatmapViewSelect');
                    var monthWrap = document.getElementById('heatmapMonthWrap');
                    var monthSelect = document.getElementById('heatmapMonthSelect');
                    var yearSelect = document.getElementById('heatmapYearSelect');
                    var viewModeInput = document.getElementById('heatmapViewMode');
                    var monthInput = document.getElementById('heatmapMonth');
                    var yearInput = document.getElementById('heatmapYear');
                    if (form && viewSelect) {
                        viewSelect.addEventListener('change', function() {
                            var isYear = this.value === 'year';
                            if (monthWrap) monthWrap.classList.toggle('d-none', isYear);
                            if (viewModeInput) viewModeInput.value = this.value;
                        });
                        if (monthSelect) {
                            monthSelect.addEventListener('change', function() { if (monthInput) monthInput.value = this.value; });
                        }
                        if (yearSelect) {
                            yearSelect.addEventListener('change', function() { if (yearInput) yearInput.value = this.value; });
                        }
                    }
                })();
                </script>
                @endif
            
            <div id="heatmapTableContainer" class="card-body p-0">
                @include('dashboard.partials.heatmap-table', [
                    'resources' => $resources,
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                    'period' => $period ?? 'day',
                    'maxHeight' => $isAjax ? '60vh' : '75vh'
                ])
                
                <div class="p-20 border-top bg-white d-flex flex-wrap gap-4 justify-content-center radius-bottom-12">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="octicon:dot-fill-24" class="text-danger text-lg"></iconify-icon>
                        <span class="text-xs fw-bold text-secondary-light text-uppercase tracking-wider">Hard Booked</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="octicon:dot-fill-24" class="text-warning text-lg"></iconify-icon>
                        <span class="text-xs fw-bold text-secondary-light text-uppercase tracking-wider">Soft Booked</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="octicon:dot-fill-24" class="text-success text-lg"></iconify-icon>
                        <span class="text-xs fw-bold text-secondary-light text-uppercase tracking-wider">Available</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(!request()->ajax())
    @endsection
@endif
