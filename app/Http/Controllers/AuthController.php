<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Company;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Helpers\MailSettingsHelper;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = (bool) $request->boolean('remember');

        $user = User::where('email', $credentials['email'])->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            // Check if user is deactivated
            $type = strtolower($user->type ?? 'individual');
            $isActive = false;
            
            if ($type === 'individual') {
                $isActive = $user->is_active ?? false;
            } else {
                // For company/partner, check company's is_active
                $isActive = $user->company && ($user->company->is_active ?? false);
            }
            
            if (!$isActive) {
                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Please contact administrator.',
                ])->onlyInput('email');
            }
            
            // Check for 2FA
            if ($user->two_factor_enabled && !$user->hasRole('admin') && !$user->hasRole('super-admin')) {
                $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $user->two_factor_code = $code;
                $user->two_factor_expires_at = now()->addMinutes(10);
                $user->save();

                // Apply dynamic SMTP
                MailSettingsHelper::applyByUser($user);

                // Send 2FA email
                \Illuminate\Support\Facades\Mail::raw("Your verification code is: {$code}", function ($message) use ($user) {
                    $message->to($user->email)
                            ->subject('Your 2-Step Verification Code');
                });

                // Store in session for verification
                $request->session()->put('2fa_user_id', $user->id);
                $request->session()->put('2fa_remember', $remember);

                return redirect()->route('verify-2fa');
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ])->onlyInput('email');
    }

    public function show2faForm()
    {
        if (!session()->has('2fa_user_id')) {
            return redirect()->route('index');
        }
        return view('authentication.verify-2fa');
    }

    public function verify2fa(Request $request)
    {
        $request->validate([
            'two_factor_code' => ['required', 'string'],
        ]);

        $userId = $request->session()->get('2fa_user_id');
        if (!$userId) {
            return redirect()->route('index');
        }

        $user = User::findOrFail($userId);

        // Check if user is deactivated before completing 2FA
        $type = strtolower($user->type ?? 'individual');
        $isActive = false;
        
        if ($type === 'individual') {
            $isActive = $user->is_active ?? false;
        } else {
            // For company/partner, check company's is_active
            $isActive = $user->company && ($user->company->is_active ?? false);
        }
        
        if (!$isActive) {
            $request->session()->forget(['2fa_user_id', '2fa_remember']);
            return redirect()->route('index')->withErrors([
                'email' => 'Your account has been deactivated. Please contact administrator.',
            ]);
        }

        if ($user->two_factor_code === $request->two_factor_code && now()->lt($user->two_factor_expires_at)) {
            $user->two_factor_code = null;
            $user->two_factor_expires_at = null;
            $user->save();

            Auth::login($user, $request->session()->get('2fa_remember', false));
            $request->session()->forget(['2fa_user_id', '2fa_remember']);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['two_factor_code' => 'The verification code is invalid or has expired.']);
    }

    public function register(Request $request)
    {
       
        $validated = $request->validate([
            'type' => ['required', 'in:company,individual'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6'],
        ]);

        $isCompany = $validated['type'] === 'company';

        $companyId = null;
        $userName = $isCompany ? ($validated['company_name'] ?? '') : strtok($validated['email'], '@');

        if ($isCompany) {
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('company_logos', 'public');
            }

            $company = Company::create([
                'name' => $validated['company_name'] ?? $userName,
                'country' => $validated['country'] ?? null,
                'logo' => $logoPath,
            ]);
            $companyId = $company->id;
        }

        $user = User::create([
            'name' => $userName,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'country' => $validated['country'] ?? null,
            'company_id' => $companyId,
            'type' =>  $validated['type']
        ]);

        // Assign role based on signup type
        $roleName = $isCompany ? 'admin' : 'customer';
        $guardName = config('auth.defaults.guard', 'web');
        Role::findOrCreate($roleName, $guardName);
        $user->assignRole($roleName);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success','Registerd successfully');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('index');
    }

    public function showForgotPassword()
    {
        return view('authentication.forgotPassword');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'We could not find a user with that email address.']);
        }

        // Apply SMTP settings for this user's company
        MailSettingsHelper::applyByUser($user);

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with(['success' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword($token)
    {
        return view('authentication.resetPassword', ['token' => $token]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            MailSettingsHelper::applyByUser($user);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('index')->with('success', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    /**
     * Login as another user (Admin only)
     */
    public function loginAs(Request $request, User $user)
    {
        // Check if current user is admin
        if (!auth()->user()->hasRole('admin') && !auth()->user()->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only admins can login as other users.'
            ], 403);
        }

        // Prevent admin from logging in as another admin or super-admin
        if ($user->hasRole('admin') || $user->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot login as another admin or super-admin.'
            ], 403);
        }

        // Store original admin user ID in session
        $request->session()->put('impersonating', auth()->id());
        $request->session()->put('impersonated_by', auth()->user()->name);

        // Login as the target user
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged in as ' . $user->name,
            'redirect' => route('dashboard')
        ]);
    }

    /**
     * Logout from impersonated user and return to admin account
     */
    public function logoutAs(Request $request)
    {
        if (!$request->session()->has('impersonating')) {
            return redirect()->route('dashboard')->with('error', 'Not currently impersonating any user.');
        }

        // Get original admin user ID
        $originalUserId = $request->session()->get('impersonating');
        $originalUser = User::find($originalUserId);

        if (!$originalUser) {
            $request->session()->forget(['impersonating', 'impersonated_by']);
            return redirect()->route('index')->with('error', 'Original admin account not found.');
        }

        // Logout current user
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Login as original admin
        Auth::login($originalUser);
        $request->session()->regenerate();
        $request->session()->forget(['impersonating', 'impersonated_by']);

        return redirect()->route('staff.index')->with('success', 'Returned to your admin account.');
    }
}
