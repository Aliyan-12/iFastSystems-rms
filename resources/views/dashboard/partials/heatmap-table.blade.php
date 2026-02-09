<div class="table-responsive" style="max-height: {{ $maxHeight ?? '500px' }}; overflow-y: auto;">
    <table class="table table-bordered mb-0 align-middle">
        <thead class="bg-light sticky-top" style="z-index: 20;">
            <tr>
                <th class="fw-bold bg-light position-sticky start-0 py-3" style="z-index: 30; left: 0; min-width: 200px; border-right: 2px solid #edeff2;">Resource</th>
                @php
                    $dateRange = [];
                    $current = $startDate->copy();
                    $period = $period ?? 'day';
                    
                    if ($period == 'week') {
                        while($current <= $endDate) {
                            $dateRange[] = $current->copy();
                            $current->addWeek();
                        }
                    } elseif ($period == 'month') {
                        while($current <= $endDate) {
                            $dateRange[] = $current->copy();
                            $current->addMonth();
                        }
                    } else {
                        while($current <= $endDate) {
                            $dateRange[] = $current->copy();
                            $current->addDay();
                        }
                    }
                @endphp
                
                @foreach($dateRange as $date)
                @php
                    $isPastDate = $date->lt(today());
                @endphp
                <th class="text-center text-nowrap py-3" style="min-width: {{ $period == 'day' ? '65px' : '130px' }}; font-size: 11px; {{ $isPastDate ? 'opacity: 0.6; background-color: #f8f9fa;' : '' }}">
                    @if($period == 'week')
                        <div class="fw-bold {{ $isPastDate ? 'text-secondary' : 'text-dark' }} mb-0 line-height-1">{{ $date->format('M d') }}</div>
                        <div class="text-xs text-secondary-light font-normal mt-1">Week</div>
                    @elseif($period == 'month')
                        <div class="fw-bold {{ $isPastDate ? 'text-secondary' : 'text-dark' }} mb-0 line-height-1">{{ $date->format('M Y') }}</div>
                    @else
                        <div class="fw-bold {{ $isPastDate ? 'text-secondary' : 'text-dark' }} mb-0 line-height-1">{{ $date->format('M d') }}</div>
                        <div class="text-xs text-secondary-light font-normal mt-1">{{ $date->format('D') }}</div>
                    @endif
                </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($resources ?? [] as $resource)
            <tr>
                <td class="bg-white position-sticky start-0 py-3 ps-4" style="left: 0; z-index: 10; border-right: 2px solid #edeff2;">
                    <div class="d-flex align-items-center gap-3">
                        @if($resource->image)
                            <img src="{{ asset('storage/' . $resource->image) }}" class="w-32-px h-32-px rounded-circle object-fit-cover border border-2 border-white shadow-sm" alt="">
                        @else
                            <div class="w-32-px h-32-px rounded-circle bg-primary-50 text-primary-600 d-flex justify-content-center align-items-center fw-bold shadow-sm border border-2 border-white" style="font-size: 12px;">
                                {{ substr($resource->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark text-sm mb-0 line-height-1">{{ $resource->name }}</span>
                            <span class="text-xs text-secondary-light mt-1">{{ $resource->designation->title ?? ($resource->roles->first()->name ?? 'Resource') }}</span>
                        </div>
                    </div>
                </td>
                
                @foreach($dateRange as $slotStart)
                    @php
                        $isPastSlot = $slotStart->lt(today());
                        $slotEnd = $slotStart->copy();
                        if ($period == 'week') {
                            $slotEnd->addDays(6);
                        } elseif ($period == 'month') {
                            $slotEnd->addMonth()->subDay();
                        }
                        
                        $allocations = $resource->resourceAllocations->filter(function($alloc) use ($slotStart, $slotEnd) {
                            $allocStart = \Carbon\Carbon::parse($alloc->start_date);
                            $allocEnd = \Carbon\Carbon::parse($alloc->end_date);
                            return $allocStart <= $slotEnd && $allocEnd >= $slotStart;
                        });
                        
                        $hasHard = $allocations->where('booking_type', 'hard')->count() > 0;
                        $hasSoft = $allocations->where('booking_type', 'soft')->count() > 0;
                        
                        $dotClass = 'text-success';
                        $bgColor = '#f0fff4';
                        
                        if ($hasHard) {
                            $dotClass = 'text-danger';
                            $bgColor = '#fff5f5';
                        } elseif ($hasSoft) {
                            $dotClass = 'text-warning';
                            $bgColor = '#fffbeb';
                        }
                        
                        if ($isPastSlot) {
                            $bgColor = '#f8f9fa'; // Light gray for past
                            $dotClass .= ' opacity-50'; // Dim the dot for past
                        }
                    @endphp
                    
                    <td class="text-center py-3" style="background: {{ $bgColor }}; border-bottom: 1px solid #edeff2;">
                        <iconify-icon icon="octicon:dot-fill-24" class="{{ $dotClass }} text-xl"></iconify-icon>
                    </td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($dateRange) + 1 }}" class="text-center py-24 text-muted">No resources found</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
