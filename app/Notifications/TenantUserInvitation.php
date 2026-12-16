<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantUserInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly UserRole $role,
        public readonly string $temporaryPassword,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $portalUrl = url('/'.$this->tenant->slug.'/dashboard');

        return (new MailMessage)
            ->subject("Invitation to {$this->tenant->name} â€” Rural Electrification Decision Support System")
            ->greeting('Welcome to Rural Electrification Decision Support System')
            ->line("You have been invited to join {$this->tenant->name} as {$this->role->value}.")
            ->line("Temporary Password: {$this->temporaryPassword}")
            ->action('Access State Portal', $portalUrl)
            ->line('Please sign in and update your password immediately.');
    }
}
