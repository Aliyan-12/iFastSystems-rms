@extends('layout.layout')

@php
    $title    = 'Edit Email Setting';
    $subTitle = 'Update SMTP configuration';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Edit Email Setting</h5>
                <p class="text-muted mb-0">Update SMTP configuration</p>
            </div>
            <a href="{{ route('email.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        @if($errors->any())
            <div class="alert alert-danger radius-8">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('email.store') }}" autocomplete="off">
            @csrf
            @if(isset($emailSetting))
                <input type="hidden" name="id" value="{{ $emailSetting->id }}">
            @endif

            {{-- ===================== SMTP ===================== --}}
            <h6 class="mb-3"> SMTP Configuration</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">SMTP Host <span class="text-danger">*</span></label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $emailSetting->smtp_host ?? '') }}" 
                           class="form-control radius-8 @error('smtp_host') is-invalid @enderror" 
                           placeholder="smtp.gmail.com" required>
                    @error('smtp_host') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">SMTP Port <span class="text-danger">*</span></label>
                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $emailSetting->smtp_port ?? '') }}" 
                           class="form-control radius-8 @error('smtp_port') is-invalid @enderror" 
                           placeholder="587" min="1" max="65535" required>
                    @error('smtp_port') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Encryption</label>
                    <select name="smtp_encryption" class="form-select radius-8 @error('smtp_encryption') is-invalid @enderror">
                        @php $enc = old('smtp_encryption', $emailSetting->smtp_encryption ?? ''); @endphp
                        <option value="" {{ $enc === '' ? 'selected' : '' }}>None</option>
                        <option value="ssl" {{ $enc === 'ssl' ? 'selected' : '' }}>SSL</option>
                        <option value="tls" {{ $enc === 'tls' ? 'selected' : '' }}>TLS</option>
                    </select>
                    @error('smtp_encryption') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">SMTP Username <span class="text-danger">*</span></label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $emailSetting->smtp_username ?? '') }}" 
                           class="form-control radius-8 @error('smtp_username') is-invalid @enderror" 
                           placeholder="your-email@gmail.com" required>
                    @error('smtp_username') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">SMTP Password</label>
                    <input type="password" name="smtp_password" 
                           class="form-control radius-8 @error('smtp_password') is-invalid @enderror" 
                           placeholder="Leave blank to keep current password">
                    {{-- <small class="form-text text-muted">Leave blank to keep the current password</small> --}}
                    @error('smtp_password') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">From Address <span class="text-danger">*</span></label>
                    <input type="email" name="from_address" value="{{ old('from_address', $emailSetting->from_address ?? '') }}" 
                           class="form-control radius-8 @error('from_address') is-invalid @enderror" 
                           placeholder="noreply@yourcompany.com" required>
                    @error('from_address') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">From Name <span class="text-danger">*</span></label>
                    <input type="text" name="from_name" value="{{ old('from_name', $emailSetting->from_name ?? '') }}" 
                           class="form-control radius-8 @error('from_name') is-invalid @enderror" 
                           placeholder="Your Company Name" required>
                    @error('from_name') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror
                </div>
            </div>

            {{-- ===================== STATUS ===================== --}}
            <h6 class="mb-3 mt-4"> Settings</h6>
            <div class="row">
                <div class="col-md-12 mb-3">
    <div class="form-check d-flex  align-items-center text-center">
        
        <input class="form-check-input me-2" 
               type="checkbox" 
               name="is_active" 
               value="1" 
               id="is_active"
               {{ old('is_active', $emailSetting->is_active ?? '') ? 'checked' : '' }}>

        <label class="form-check-label mb-0" for="is_active">
            Set as active email configuration
        </label>
    <small class="form-text text-muted text-center mt-1">
        Only one email setting can be active at a time. Activating this will deactivate others.
    </small>
</div></div>

            </div>

            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                <a href="{{ route('email.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Setting
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
