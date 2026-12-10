<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class EvotingResetPassword extends ResetPassword
{
    protected function buildMailMessage($url)
    {
        $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');
        $fromAddress = config('mail.evoting.from_address') ?: config('mail.from.address');

        return (new MailMessage)
            ->mailer('evoting')
            ->from($fromAddress, 'CICS E-Voting System')
            ->subject('Reset your CICS E-Voting password')
            ->view('emails.password-reset', [
                'url' => $url,
                'expireMinutes' => $expireMinutes,
            ])
            ->text('emails.password-reset-text', [
                'url' => $url,
                'expireMinutes' => $expireMinutes,
            ]);
    }
}
