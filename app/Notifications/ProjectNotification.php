<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectNotification extends Notification
{
    protected $type;
    protected $title;
    protected $message;
    protected $project;
    protected $task;
    protected $url;
    protected $icon;
    protected $color;

    public function __construct($type, $title, $message, $project = null, $task = null, $url = null, $icon = 'iconoir:bell', $color = 'primary')
    {
        $this->type = $type;
        $this->title = $title;
        $this->message = $message;
        $this->project = $project;
        $this->task = $task;
        $this->url = $url;
        $this->icon = $icon;
        $this->color = $color;
    }

    public function via($notifiable)
    {
        // Only database notifications - immediate save to database
        // Email is sent separately via sendProjectEmail method in controller
        return ['database'];
    }

    public function toMail($notifiable)
    {
        $mailMessage = (new MailMessage)
            ->subject($this->title)
            ->line($this->message);

        if ($this->project) {
            $mailMessage->line("Project: {$this->project->name}");
        }

        if ($this->url) {
            $mailMessage->action('View Details', $this->url);
        }

        return $mailMessage;
    }

    public function toDatabase($notifiable)
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'project_id' => $this->project ? $this->project->id : null,
            'project_name' => $this->project ? $this->project->name : null,
            'company_id' => $this->project ? $this->project->company_id : ($notifiable->company_id ?? null),
            'task_name' => $this->task ? ($this->task['task_name'] ?? null) : null,
            'url' => $this->url,
            'icon' => $this->icon,
            'color' => $this->color,
        ];
    }
}

