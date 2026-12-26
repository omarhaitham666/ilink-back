<?php

declare(strict_types=1);

namespace App\Domains\Accounts;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordChanged extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your iLink password changed')->line('Your password has been reset. If this was not you, contact support immediately.');
    }
}
