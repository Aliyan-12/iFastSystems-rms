<!-- meta tags and other links -->
<!DOCTYPE html>
<html lang="en" data-theme="light">

<x-head/>

<body>
<x-alerts />
    <section class="auth bg-base d-flex flex-wrap"
         style="background-image: url('{{ asset('assets/images/login-screen.jpg') }}'); 
                background-size: cover; 
            
                background-position: center;"
                >
       
        <div class="auth-left d-lg-block d-none" style="background: transparent ;">

            {{-- <div class="d-flex align-items-center flex-column h-100 justify-content-center">
               <img src="{{ asset('assets/images/login-screen.jpg') }}" alt=""> 
            </div> --}}
        </div>
        <div class="auth-right py-32 px-24 d-flex flex-column justify-content-center">
            <div class="max-w-464-px mx-auto w-100" style="background: rgba(255, 255, 255, 0.386); padding: 25px; border-radius: 20px; 
            border: 1px solid rgba(255, 255, 255, 0.386); 
            box-shadow: 0px 4px 20px rgba(0,0,0,0.1);">
                <div>
                    {{-- <a href="{{ route('index') }}" class="mb-40 max-w-290-px">
                        <img src="{{ asset('assets/images/logo.png') }}" alt="">
                    </a> --}}
                    <h4 class="mb-12">Welcome to IFAST</h4>
                    <p class="mb-32 text-secondary-light text-lg">Steamline Your Resources</p>
                </div>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="icon-field mb-16">
                        <span class="icon top-50 translate-middle-y">
                            <iconify-icon icon="mage:email"></iconify-icon>
                        </span>
                        <input type="email" name="email" class="form-control h-56-px bg-neutral-50 radius-12" placeholder="Email" value="{{ old('email') }}" required>
                    </div>
                    <div class="position-relative mb-20">
                        <div class="icon-field">
                            <span class="icon top-50 translate-middle-y">
                                <iconify-icon icon="solar:lock-password-outline"></iconify-icon>
                            </span>
                            <input type="password" name="password" class="form-control h-56-px bg-neutral-50 radius-12" id="your-password" placeholder="Password" required>
                        </div>
                        <span class="toggle-password cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light" data-toggle="#your-password" style="z-index: 10;">
                            <iconify-icon icon="solar:eye-outline" class="toggle-password-icon"></iconify-icon>
                        </span>
                    </div>
                    <div class="">
                        <div class="d-flex justify-content-between gap-2">
                        <div class="form-check style-check d-flex align-items-center">
    <input
        class="form-check-input"
        type="checkbox"
        name="remember"
        value="1"
        id="remember"
        style="border:2px solid #000;"
    >
    <label class="form-check-label" for="remember">Remember me</label>
</div>

                            <a  href="{{ route('forgot-password') }}" class="text-primary-600 fw-medium">Forgot Password?</a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary text-sm btn-sm px-12 py-16 w-100 radius-12 mt-32"> Sign In</button>

                    
                    {{-- <div class="mt-32 text-center text-sm">
                        <p class="mb-0">Don’t have an account?<a  href="{{ route('signup') }}" class="text-primary-600 fw-semibold">Sign Up</a></p>
                    </div> --}}

                </form>
            </div>
        </div>
    </section>

@push('scripts')
<script>
    // Password Show/Hide Toggle
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.querySelector('.toggle-password');
        const passwordInput = document.getElementById('your-password');
        
        if (togglePassword && passwordInput) {
            const iconElement = togglePassword.querySelector('iconify-icon');
            
            togglePassword.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Toggle password visibility
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    if (iconElement) {
                        iconElement.setAttribute('icon', 'solar:eye-closed-outline');
                    }
                } else {
                    passwordInput.type = 'password';
                    if (iconElement) {
                        iconElement.setAttribute('icon', 'solar:eye-outline');
                    }
                }
            });
        }
    });
</script>
@endpush

<x-script />

</body>

</html>