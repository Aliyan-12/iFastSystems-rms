<!-- meta tags and other links -->
<!DOCTYPE html>
<html lang="en" data-theme="light">

<x-head />

<body>

    <section class="auth bg-base d-flex flex-wrap"
         style="background-image: url('{{ asset('assets/images/login-screen.jpg') }}'); 
                background-size: cover; 
                background-position: center;">
       
        <div class="auth-left d-lg-block d-none" style="background: transparent ;"></div>
        <div class="auth-right py-32 px-24 d-flex flex-column justify-content-center">
            <div class="max-w-464-px mx-auto w-100" style="background: rgba(255, 255, 255, 0.386); padding: 25px; border-radius: 20px; 
            border: 1px solid rgba(255, 255, 255, 0.386); 
            box-shadow: 0px 4px 20px rgba(0,0,0,0.1);">
                <div>
                    <h4 class="mb-12">2-Step Verification</h4>
                    <p class="mb-32 text-secondary-light text-lg">Enter the 6-digit code sent to your email to verify your identity.</p>
                </div>
                <x-alerts />
                <form method="POST" action="{{ route('verify-2fa.post') }}">
                    @csrf
                    <div class="icon-field mb-16">
                        <span class="icon top-50 translate-middle-y">
                            <iconify-icon icon="material-symbols:lock-outline"></iconify-icon>
                        </span>
                        <input type="text" name="two_factor_code" class="form-control h-56-px bg-neutral-50 radius-12" placeholder="Enter 6-digit code" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary text-sm btn-sm px-12 py-16 w-100 radius-12 mt-32">Verify Code</button>

                    <div class="text-center mt-24">
                        <p class="mb-0">Didn't receive the code? <a href="{{ route('index') }}" class="text-primary-600 fw-semibold">Back to Login</a></p>
                    </div>
                </form>
            </div>
        </div>
    </section>

<x-script/>

</body>

</html>
