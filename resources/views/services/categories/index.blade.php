@extends('layout.layout')

@php
$title = 'Service Categories';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <form class="navbar-search" method="GET" action="{{ route('service-categories.index') }}">
                <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}"
                    placeholder="Search Categories">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <a href="{{ route('service-categories.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        <a href="{{ route('service-categories.create') }}"
            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
            Add New Category
        </a>
    </div>

    <div class="card-body p-24">
        <div class="table-responsive scroll-sm">
            <table id="categoriesTable" class="table bordered-table sm-table mb-0">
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
                        <th scope="col">Description</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $idx => $category)
                    <tr data-category-id="{{ $category->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                </div>
                                {{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }}
                            </div>
                        </td>
                        <td class="align-middle">
                            <span class="fw-medium text-secondary-light">{{ $category->name }}</span>
                        </td>
                        <td class="align-middle">
                            <span class="text-secondary-light">{{ Str::limit($category->description, 50) ?: '-' }}</span>
                        </td>
                        <td class="text-center align-middle">
                            @if($category->is_active)
                            <span
                                class="bg-success-focus text-success-600 border border-success-main px-20 py-4 radius-4 fw-medium text-sm">Active</span>
                            @else
                            <span
                                class="bg-danger-focus text-danger-600 border border-danger-main px-20 py-4 radius-4 fw-medium text-sm">Inactive</span>
                            @endif
                        </td>
                        <td class="text-center align-middle">
                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                <a href="{{ route('service-categories.show', $category) }}"
                                    class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    title="View Details">
                                    <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                </a>

                                <a href="{{ route('service-categories.edit', $category) }}"
                                    class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    title="Edit">
                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </a>

                                <form action="{{ route('service-categories.destroy', $category) }}" method="POST"
                                    class="d-inline" onsubmit="return confirm('Delete this category? This will also delete all services in this category.')">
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
                        <td colspan="5" class="text-center py-4">
                            <span class="text-secondary-light">No categories found</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($categories->count())
                {{ ($categories->currentPage() - 1) * $categories->perPage() + 1 }}
                to
                {{ ($categories->currentPage() - 1) * $categories->perPage() + $categories->count() }}
                of
                {{ $categories->total() }}
                entries
                @else
                0 entries
                @endif
            </span>
            <x-pagination :paginator="$categories" />
        </div>
    </div>
</div>

@endsection
