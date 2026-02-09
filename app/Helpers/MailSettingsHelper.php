<?php

namespace App\Helpers;

use App\Models\EmailSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;

class MailSettingsHelper
{
    /**
     * Apply SMTP settings for a specific company
     *
     * @param int|null $companyId
     * @return bool
     */
    public static function applyByCompanyId($companyId)
    {
        if (!$companyId) {
            return false;
        }

        $emailSetting = EmailSetting::where('company_id', $companyId)
            ->where('is_active', true)
            ->first();

        if ($emailSetting) {
            self::applySettings($emailSetting);
            return true;
        }

        return false;
    }

    /**
     * Apply SMTP settings for a specific user
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public static function applyByUser($user)
    {
        return self::applyByCompanyId($user->company_id);
    }

    /**
     * Internal method to set config values
     *
     * @param \App\Models\EmailSetting $emailSetting
     * @return void
     */
    protected static function applySettings($emailSetting)
    {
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
