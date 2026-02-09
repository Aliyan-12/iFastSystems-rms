<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SkillNotification extends Notification
{
    protected $type;
    protected $title;
    protected $message;
    protected $skill;
    protected $user;
    protected $url;
    protected $icon;
    protected $color;

    public function __construct($type, $title, $message, $skill = null, $user = null, $url = null, $icon = 'mdi:school', $color = 'primary')
    {
        $this->type = $type;
        $this->title = $title;
        $this->message = $message;
        $this->skill = $skill;
        $this->user = $user;
        $this->url = $url;
        $this->icon = $icon;
        $this->color = $color;
    }

    public function via($notifiable)
    {
        // Only database notifications - email is sent separately
        return ['database'];
    }

    public function toMail($notifiable)
    {
        $mailMessage = (new MailMessage)
            ->subject($this->title)
            ->line($this->message);

        if ($this->user) {
            $mailMessage->line("Resource: {$this->user->name}");
        }

        if ($this->skill) {
            $skillName = $this->skill->service ? $this->skill->service->name : ($this->skill->equipment ? $this->skill->equipment->name : 'Skill');
            $mailMessage->line("Skill: {$skillName}");
            $mailMessage->line("Level: " . ucfirst($this->skill->level ?? 'N/A'));
        }

        if ($this->url) {
            $mailMessage->action('View Details', $this->url);
        }

        return $mailMessage;
    }

    public function toDatabase($notifiable)
    {
        $skillName = 'N/A';
        if ($this->skill) {
            if ($this->skill->service) {
                $skillName = $this->skill->service->name;
            } elseif ($this->skill->equipment) {
                $skillName = $this->skill->equipment->name;
            }
        }

        return [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'skill_id' => $this->skill ? $this->skill->id : null,
            'skill_name' => $skillName,
            'user_id' => $this->user ? $this->user->id : null,
            'user_name' => $this->user ? $this->user->name : null,
            'company_id' => $this->user ? $this->user->company_id : ($notifiable->company_id ?? null),
            'url' => $this->url,
            'icon' => $this->icon,
            'color' => $this->color,
        ];
    }
}
