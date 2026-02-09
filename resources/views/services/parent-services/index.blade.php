@extends('layout.layout')

@php
$title = ' Services';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div
        class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <form class="navbar-search" method="GET" action="{{ route('parent-services.index') }}">
                <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}"
                    placeholder="Search Parent Service">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <a href="{{ route('parent-services.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        <div class="d-flex align-items-center gap-2">
           
            <a href="{{ route('parent-services.create') }}" 
               class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                Add New  Service
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        <div class="table-responsive scroll-sm">
            <table id="parentServicesTable" class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border input-form-dark" type="checkbox">
                                </div>
                                S.L
                            </div>
                        </th>
                        <th scope="col">Name</th>
                        <th scope="col">Category</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @isset($parentServices)
                    @forelse($parentServices as $idx => $parentService)
                    <tr data-parent-service-id="{{ $parentService->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                </div>
                                {{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }}
                            </div>
                        </td>
                        <td class="align-middle">
                            <span class="fw-medium text-secondary-light">{{ $parentService->name }}</span>
                        </td>
                        <td class="align-middle">
                            @if($parentService->category)
                                <span class="badge bg-primary text-white">{{ $parentService->category->name }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                       
                      
                        <td class="text-center align-middle">
                            @if($parentService->is_active)
                            <span
                                class="bg-success-focus text-success-600 border border-success-main px-20 py-4 radius-4 fw-medium text-sm">Active</span>
                            @else
                            <span
                                class="bg-danger-focus text-danger-600 border border-danger-main px-20 py-4 radius-4 fw-medium text-sm">Inactive</span>
                            @endif
                        </td>
                        <td class="text-center align-middle">
                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                <a href="{{ route('parent-services.show', $parentService) }}"
                                    class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    title="View">
                                    <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                </a>
                                
                                <a href="{{ route('parent-services.edit', $parentService) }}"
                                    class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    title="Edit">
                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </a>

                                <form action="{{ route('parent-services.destroy', $parentService->id) }}" method="POST"
                                    class="d-inline" onsubmit="return confirm('Delete this parent service?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                        title="Delete">
                                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <span class="text-secondary-light">No parent services found</span>
                        </td>
                    </tr>
                    @endforelse
                    @else
                    {{-- No $parentServices passed from controller --}}
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <span class="text-secondary-light">Provide $parentServices from controller to render rows
                                here.</span>
                        </td>
                    </tr>
                    @endisset
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($parentServices->count())
                {{ ($parentServices->currentPage() - 1) * $parentServices->perPage() + 1 }}
                to
                {{ ($parentServices->currentPage() - 1) * $parentServices->perPage() + $parentServices->count() }}
                of
                {{ $parentServices->total() }}
                entries
                @else
                0 entries
                @endif
            </span>
            <x-pagination :paginator="$parentServices" />
        </div>
    </div>
</div>

@endsection
