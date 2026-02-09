<?php

namespace App\Services;

use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailTemplateService
{
    /**
     * Render email template with variables
     *
     * @param string $templateName
     * @param array $variables
     * @param int|null $companyId Optional company ID to get company-specific template
     * @return array|null ['subject' => string, 'body' => string, 'from_name' => string]
     */
    public static function render($templateName, array $variables = [], $companyId = null)
    {
        $template = EmailTemplate::getByName($templateName, $companyId);
        
        if (!$template) {
            Log::warning("Email template '{$templateName}' not found for company ID: " . ($companyId ?? 'null'));
            return null;
        }

        $subject = self::replaceVariables($template->subject, $variables);
        $body = self::replaceVariables($template->body, $variables);
        $fromName = $template->from_name ? self::replaceVariables($template->from_name, $variables) : null;

        return [
            'subject' => $subject,
            'body' => $body,
            'from_name' => $fromName,
            'send_as_plaintext' => $template->send_as_plaintext
        ];
    }

    /**
     * Replace variables in template string
     *
     * @param string $content
     * @param array $variables
     * @return string
     */
    protected static function replaceVariables($content, array $variables)
    {
        foreach ($variables as $key => $value) {
            // Replace {{variable}} format
            $content = str_replace('{{' . $key . '}}', $value ?? '', $content);
            $content = str_replace('{{ ' . $key . ' }}', $value ?? '', $content);
            // Replace {variable} format
            $content = str_replace('{' . $key . '}', $value ?? '', $content);
            $content = str_replace('{ ' . $key . ' }', $value ?? '', $content);
        }
        
        return $content;
    }

    /**
     * Send email using template
     *
     * @param string|array $to Email address(es)
     * @param string $templateName
     * @param array $variables
     * @param int|null $companyId Optional company ID to get company-specific template
     * @return bool
     */
    public static function send($to, $templateName, array $variables = [], $companyId = null)
    {
        $rendered = self::render($templateName, $variables, $companyId);
        
        if (!$rendered) {
            return false;
        }

        try {
            $recipients = is_array($to) ? $to : [$to];
            
            foreach ($recipients as $recipient) {
                if (filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                    if ($rendered['send_as_plaintext']) {
                        // Send as plaintext
                        Mail::raw(strip_tags($rendered['body']), function ($message) use ($recipient, $rendered) {
                            $message->to($recipient)
                                    ->subject($rendered['subject']);
                            if ($rendered['from_name']) {
                                $message->from(config('mail.from.address'), $rendered['from_name']);
                            }
                        });
                    } else {
                        // Send as HTML
                        Mail::html($rendered['body'], function ($message) use ($recipient, $rendered) {
                            $message->to($recipient)
                                    ->subject($rendered['subject']);
                            if ($rendered['from_name']) {
                                $message->from(config('mail.from.address'), $rendered['from_name']);
                            }
                        });
                    }
                }
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get available variables for a template
     *
     * @param string $templateName
     * @param int|null $companyId
     * @return array
     */
    public static function getVariables($templateName, $companyId = null)
    {
        $template = EmailTemplate::getByName($templateName, $companyId);
        
        if (!$template) {
            return [];
        }

        return $template->variables ?? [];
    }
}
