<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\EmailSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;

class EmailConfig
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->company_id) {
            $emailSetting = EmailSetting::where('company_id', Auth::user()->company_id)
                ->where('is_active', true)
                ->first();

            if ($emailSetting) {
                $config = [
                    'transport' => 'smtp',
                    'host' => $emailSetting->smtp_host,
                    'port' => $emailSetting->smtp_port,
                    'encryption' => $emailSetting->smtp_encryption,
                    'username' => $emailSetting->smtp_username,
                    'password' => $emailSetting->smtp_password,
                    'timeout' => null,
                    'auth_mode' => null,
                ];

                Config::set('mail.mailers.smtp', array_merge(Config::get('mail.mailers.smtp', []), $config));
                Config::set('mail.default', 'smtp');
                Config::set('mail.from.address', $emailSetting->from_address);
                Config::set('mail.from.name', $emailSetting->from_name);

                // Reset the mailer to apply new settings in the current request
                app()->forgetInstance('mailer');
                app()->make('mailer');
            }
        }

        return $next($request);
    }
}
