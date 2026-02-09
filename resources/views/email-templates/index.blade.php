@extends('layout.layout')

@php
$title = 'Email Templates';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('email-templates.index') }}" id="searchForm">
                            <input type="text"
                                   class="bg-base h-40-px w-auto"
                                   name="q"
                                   value="{{ request('q') }}"
                                   placeholder="Search templates">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit"
                                form="searchForm"
                                class="btn btn-sm btn-primary d-flex align-items-center justify-content-center"
                                style="width: 40px; height: 40px; margin-left: -1px;"
                                title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>

                    <select name="category"
                            class="form-select form-select-sm radius-8"
                            style="width: 160px; height: 40px;"
                            form="searchForm"
                            onchange="document.getElementById('searchForm').submit();">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>

                    <a href="{{ route('email-templates.index') }}"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1"
                       style="width: auto; height: 40px;"
                       title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>
                </div>
            </div>

            <div class="card-body p-24">
                @if(session('success'))
                    <div class="alert alert-success radius-8 mb-16">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger radius-8 mb-16">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- Templates Table -->
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border input-form-dark" type="checkbox" disabled>
                                        </div>
                                        S.L
                                    </div>
                                </th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($templates as $index => $template)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-10">
                                            <div class="form-check style-check d-flex align-items-center">
                                                <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" disabled>
                                            </div>
                                            {{ str_pad($index + 1 + (($templates->currentPage() - 1) * $templates->perPage()), 2, '0', STR_PAD_LEFT) }}
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <span class="fw-medium text-secondary-light">{{ $template->name }}</span>
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge bg-info text-white">{{ ucfirst($template->category) }}</span>
                                    </td>
                                    <td class="align-middle">
                                        <span class="text-secondary-light">{{ Str::limit($template->subject, 50) }}</span>
                                    </td>
                                    <td class="align-middle">
                                        @if($template->isGlobal())
                                            <span class="badge bg-secondary">Global</span>
                                        @else
                                            <span class="badge bg-primary">Company</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if($template->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Disabled</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="d-flex align-items-center gap-10 justify-content-center">
                                            <!-- Preview button -->
                                            <button type="button"
                                                    class="btn-preview-template bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    data-preview-url="{{ route('email-templates.preview', $template->id) }}"
                                                    title="Preview">
                                                <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                            </button>

                                            @if($template->isGlobal() && !$template->company_id)
                                                <a href="{{ route('email-templates.create', ['clone' => $template->id]) }}"
                                                   class="bg-primary-focus text-primary-600 bg-hover-primary-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                   title="Customize">
                                                    <iconify-icon icon="lucide:copy" class="menu-icon"></iconify-icon>
                                                </a>
                                            @elseif($template->company_id)
                                                <a href="{{ route('email-templates.edit', $template->id) }}"
                                                   class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                   title="Edit">
                                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <div class="text-secondary-light">No email templates found.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($templates->hasPages())
                <div class="card-footer border-top bg-base py-12 px-24 d-flex justify-content-between align-items-center">
                    <div>
                        Showing
                        @if($templates->count())
                            {{ $templates->firstItem() }} to {{ $templates->lastItem() }}
                            of {{ $templates->total() }} entries
                        @else
                            0 entries
                        @endif
                    </div>
                    <div>
                        {{ $templates->withQueryString()->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="templatePreviewModal" tabindex="-1" aria-labelledby="templatePreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="templatePreviewLabel">Email Template Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <strong>Subject:</strong>
                    <span id="preview-subject" class="ms-2"></span>
                </div>
                <div class="border radius-8 overflow-hidden">
                    <div class="px-3 py-2 bg-success text-white fw-semibold">
                        Preview
                    </div>
                    <div id="preview-body" class="p-3" style="min-height: 300px; background: #f8fafc;">
                        <!-- Rendered HTML will be injected here -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const previewButtons = document.querySelectorAll('.btn-preview-template');
    const previewModalEl = document.getElementById('templatePreviewModal');
    if (!previewModalEl || !previewButtons.length) return;

    const previewSubjectEl = document.getElementById('preview-subject');
    const previewBodyEl = document.getElementById('preview-body');

    const modal = new bootstrap.Modal(previewModalEl);

    previewButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url = btn.getAttribute('data-preview-url');
            if (!url) return;

            previewSubjectEl.textContent = 'Loading...';
            previewBodyEl.innerHTML = '<p class=\"text-muted\">Loading preview...</p>';

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Failed to load preview');
                    }
                    return response.json();
                })
                .then(function (data) {
                    previewSubjectEl.textContent = data.subject || '';
                    previewBodyEl.innerHTML = data.body || '<p class=\"text-muted\">No body content.</p>';
                    modal.show();
                })
                .catch(function () {
                    previewSubjectEl.textContent = 'Error';
                    previewBodyEl.innerHTML = '<p class=\"text-danger\">Unable to load preview. Please try again.</p>';
                    modal.show();
                });
        });
    });
});
</script>
@endpush
