<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

abstract class RempNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function preferenceKey(): string;

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function actionUrl(): string;

    public function actionLabel(): string
    {
        return 'Open in the System';
    }

    /**
     * Always delivers to database; delivers to mail only if user preference allows it.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable instanceof User) {
            if ($notifiable->wantsEmailNotification($this->preferenceKey())) {
                $channels[] = 'mail';
            }
        } else {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[Rural Electrification Decision Support System] '.$this->title())
            ->greeting('Hello,')
            ->line($this->body())
            ->action($this->actionLabel(), url($this->actionUrl()))
            ->line('Rural Electrification Decision Support System.');
    }

    /**
     * @return array{type: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->preferenceKey(),
            'title' => $this->title(),
            'message' => $this->body(),
            'url' => $this->actionUrl(),
        ];
    }
}
