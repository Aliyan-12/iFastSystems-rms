@extends('layout.layout')

@php
$title = 'Create Email Template';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                <div class="d-flex flex-column">
                    <h5 class="mb-0">Create Email Template</h5>
                    <small class="text-muted mb-0">Add a new configurable email template</small>
                </div>
                <a href="{{ route('email-templates.index') }}" class="btn btn-outline-secondary btn-sm">
                    <iconify-icon icon="mdi:arrow-left"></iconify-icon> Back
                </a>
            </div>

            <div class="card-body p-24">
                @if($errors->any())
                    <div class="alert alert-danger radius-8 mb-16">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(isset($template) && $template)
                    <div class="alert alert-success radius-8 mb-16">
                        <iconify-icon icon="mdi:information" class="icon"></iconify-icon>
                        Cloning template: <strong>{{ $template->name }}</strong>. You can modify the values below.
                    </div>
                @endif

                <form method="POST" action="{{ route('email-templates.store') }}" id="email-template-form">
                    @csrf

                    <div class="row">
                        <!-- Template Title & Category (same row) -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">* Template Title <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="name" 
                                   value="{{ old('name', $template->name ?? '') }}"
                                   class="form-control radius-8 @error('name') is-invalid @enderror"
                                   placeholder="e.g., New Ticket Opened (Opened by Staff, Sent to Customer)"
                                   required>
                            <small class="form-text text-muted">Unique identifier for this template</small>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Category -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category" 
                                    id="category-select"
                                    class="form-select radius-8 @error('category') is-invalid @enderror"
                                    required>
                                <option value="">Select Category</option>
                                <option value="project" {{ old('category', $template->category ?? '') === 'project' ? 'selected' : '' }}>Project</option>
                                <option value="task" {{ old('category', $template->category ?? '') === 'task' ? 'selected' : '' }}>Task</option>
                                <option value="user" {{ old('category', $template->category ?? '') === 'user' ? 'selected' : '' }}>User</option>
                                <option value="subscription" {{ old('category', $template->category ?? '') === 'subscription' ? 'selected' : '' }}>Subscription</option>
                                <option value="notification" {{ old('category', $template->category ?? '') === 'notification' ? 'selected' : '' }}>Notification</option>
                                <option value="general" {{ old('category', $template->category ?? '') === 'general' ? 'selected' : '' }}>General</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Subject -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" 
                                   name="subject" 
                                   id="email-subject-input"
                                   value="{{ old('subject', $template->subject ?? '') }}"
                                   class="form-control radius-8 @error('subject') is-invalid @enderror"
                                   placeholder="e.g., New Support Ticket Opened"
                                   required>
                            <small class="form-text text-muted">Use variables like @{{user_name}}, @{{project_name}}, etc. in the subject if needed.</small>
                            @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- From Name (auto-filled from logged-in company, non editable) -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">* From Name <span class="text-danger">*</span></label>
                            @php
                                $loggedInCompanyName = optional(auth()->user()->company)->name ?? '{companyname}';
                                $fromNameValue = old('from_name', $loggedInCompanyName);
                            @endphp
                            <input type="text" 
                                   value="{{ $fromNameValue }}"
                                   class="form-control radius-8 bg-light"
                                   readonly
                                   disabled>
                            <input type="hidden" 
                                   name="from_name" 
                                   value="{{ $fromNameValue }}">
                            <small class="form-text text-muted">This is taken from your company name and cannot be edited here.</small>
                            @error('from_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Email Options, Available Variables removed as requested -->

                        <!-- Editable Message Body (with editor) -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Message Body</label>

                            <!-- Quill Editor Container -->
                            <div class="border radius-8 overflow-hidden">
                                <!-- Toolbar -->
                                <div id="message-body-toolbar" class="p-2 border-bottom bg-light">
                                    <span class="ql-formats">
                                        <select class="ql-font"></select>
                                        <select class="ql-size"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-bold"></button>
                                        <button class="ql-italic"></button>
                                        <button class="ql-underline"></button>
                                        <button class="ql-strike"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <select class="ql-color"></select>
                                        <select class="ql-background"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-header" value="1"></button>
                                        <button class="ql-header" value="2"></button>
                                        <button class="ql-blockquote"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-list" value="ordered"></button>
                                        <button class="ql-list" value="bullet"></button>
                                        <button class="ql-indent" value="-1"></button>
                                        <button class="ql-indent" value="+1"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <select class="ql-align"></select>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-link"></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button class="ql-clean"></button>
                                    </span>
                                </div>

                                <!-- Editor -->
                                <div id="message-body-editor" style="min-height: 280px; background: #ffffff; padding: 16px;">
                                    {!! old('body', $template->body ?? '') !!}
                                </div>
                            </div>

                            <!-- Hidden textarea synced with editor -->
                            <textarea name="body"
                                      id="message-body-input"
                                      class="d-none"
                                      placeholder="Write the email message here. You can use variables like @{{user_name}}, @{{project_name}}, etc.">{!! old('body', $template->body ?? '') !!}</textarea>

                            <small class="form-text text-muted">This message will be sent in the email body. You can use HTML and template variables.</small>
                            @error('body')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Preview Email (Read-only) -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Preview Email <span class="text-danger">*</span></label>

                            <!-- Static Preview Box -->
                            <div class="border radius-8 overflow-hidden">
                                <!-- Preview Header (Green) -->
                                <div class="px-3 py-2 bg-success text-white fw-semibold">
                                    Preview
                                </div>

                                <!-- Preview Content (no JS, no editor) -->
                                <div style="min-height: 400px; background: #f8fafc; padding: 16px;">
                                    <p><strong>Subject:</strong> {{ old('subject', $template->subject ?? '') }}</p>
                                    <hr>
                                    {!! old('body', $template->body ?? '') !!}
                                </div>
                            </div>

                            <small class="form-text text-muted mt-2">This is a read-only preview of the email with the current subject and body.</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                        <a href="{{ route('email-templates.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="mdi:content-save"></iconify-icon> Create Template
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@section('head')
<!-- Quill.js for Message Body editor -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const subjectInput = document.getElementById('email-subject-input');
    if (!subjectInput) return;

    const VARIABLE_REGEX = /\{\{[^}]+\}\}/g;

    function getVariableRanges(value) {
        const ranges = [];
        let match;
        while ((match = VARIABLE_REGEX.exec(value)) !== null) {
            ranges.push({ start: match.index, end: match.index + match[0].length });
        }
        return ranges;
    }

    function isSelectionInsideVariable(ranges, start, end) {
        return ranges.some(function (r) {
            return start < r.end && end > r.start;
        });
    }

    subjectInput.addEventListener('keydown', function (e) {
        const value = subjectInput.value;
        const ranges = getVariableRanges(value);

        if (!ranges.length) return;

        const start = subjectInput.selectionStart;
        const end = subjectInput.selectionEnd;

        if (!isSelectionInsideVariable(ranges, start, end)) return;

        const allowedKeys = [
            'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
            'Tab', 'Shift', 'Control', 'Alt', 'Meta', 'Home', 'End'
        ];

        if (allowedKeys.includes(e.key)) return;

        // Block editing when cursor is inside any @{{ variable }}
        e.preventDefault();
    });

    subjectInput.addEventListener('paste', function (e) {
        const value = subjectInput.value;
        const ranges = getVariableRanges(value);
        if (!ranges.length) return;

        const start = subjectInput.selectionStart;
        const end = subjectInput.selectionEnd;

        if (isSelectionInsideVariable(ranges, start, end)) {
            e.preventDefault();
        }
    });

    // Quill editor for Message Body
    if (typeof Quill !== 'undefined') {
        var bodyEditorElement = document.getElementById('message-body-editor');
        var bodyHiddenInput = document.getElementById('message-body-input');
        var bodyToolbar = document.getElementById('message-body-toolbar');

        if (bodyEditorElement && bodyToolbar && bodyHiddenInput) {
            var bodyQuill = new Quill('#message-body-editor', {
                modules: {
                    toolbar: '#message-body-toolbar',
                },
                theme: 'snow',
                placeholder: 'Write the email message here...',
            });

            // Initial content from hidden textarea (in case Quill cleared div)
            if (bodyHiddenInput.value) {
                bodyQuill.clipboard.dangerouslyPasteHTML(bodyHiddenInput.value);
            }

            bodyQuill.on('text-change', function () {
                bodyHiddenInput.value = bodyQuill.root.innerHTML;
            });
        }
    }
});
</script>
@endpush