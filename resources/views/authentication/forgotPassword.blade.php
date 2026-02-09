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
                    <h4 class="mb-12">Forgot Password</h4>
                    <p class="mb-32 text-secondary-light text-lg">Enter the email address associated with your account and we will send you a link to reset your password.</p>
                </div>
                <x-alerts />
                <form method="POST" action="{{ route('forgot-password.post') }}">
                    @csrf
                    <div class="icon-field mb-16">
                        <span class="icon top-50 translate-middle-y">
                            <iconify-icon icon="mage:email"></iconify-icon>
                        </span>
                        <input type="email" name="email" class="form-control h-56-px bg-neutral-50 radius-12" placeholder="Enter Email" required>
                    </div>
                    <button type="submit" class="btn btn-primary text-sm btn-sm px-12 py-16 w-100 radius-12 mt-32">Continue</button>

                    <div class="text-center mt-24">
                        <a href="{{ route('index') }}" class="text-primary-600 fw-bold">Back to Sign In</a>
                    </div>

                    <div class="mt-32 text-center text-sm">
                        <p class="mb-0">Already have an account? <a href="{{ route('index') }}" class="text-primary-600 fw-semibold">Sign In</a></p>
                    </div>
                </form>
            </div>
        </div>
    </section>

<x-script/>

</body>

</html>