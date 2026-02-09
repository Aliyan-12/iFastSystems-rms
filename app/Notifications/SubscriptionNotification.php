<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionNotification extends Notification
{
    protected $type;
    protected $title;
    protected $message;
    protected $subscription;
    protected $url;
    protected $icon;
    protected $color;

    public function __construct($type, $title, $message, $subscription = null, $url = null, $icon = 'mdi:credit-card', $color = 'primary')
    {
        $this->type = $type;
        $this->title = $title;
        $this->message = $message;
        $this->subscription = $subscription;
        $this->url = $url;
        $this->icon = $icon;
        $this->color = $color;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toMail($notifiable)
    {
        $mailMessage = (new MailMessage)
            ->subject($this->title)
            ->line($this->message);

        if ($this->subscription) {
            $mailMessage->line("Plan: {$this->subscription->plan->name}");
            $mailMessage->line("Amount: $" . number_format($this->subscription->amount, 2));
        }

        if ($this->url) {
            $mailMessage->action('View Details', $this->url);
        }

        return $mailMessage;
    }

    public function toDatabase($notifiable)
    {
        $companyId = $this->subscription ? $this->subscription->company_id : ($notifiable->company_id ?? null);
        
        return [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'subscription_id' => $this->subscription ? $this->subscription->id : null,
            'plan_name' => $this->subscription && $this->subscription->plan ? $this->subscription->plan->name : null,
            'company_id' => $companyId,
            'url' => $this->url,
            'icon' => $this->icon,
            'color' => $this->color,
        ];
    }
}

