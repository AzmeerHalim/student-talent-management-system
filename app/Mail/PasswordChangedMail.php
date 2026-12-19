<?php

namespace App\Mail;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Security notice sent after an account password changes, so the owner can
 * act if they did not make the change. It never contains the password.
 */
class PasswordChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public const VIA_ACCOUNT = 'account';

    public const VIA_RESET = 'reset';

    public function __construct(
        public User $user,
        public CarbonInterface $changedAt,
        public string $via = self::VIA_ACCOUNT,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[TalentSys FSKTM] Your password was changed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-changed',
            with: [
                'changedAtText' => $this->changedAt->copy()->timezone('Asia/Kuala_Lumpur')->format('j F Y, g:i A').' (MYT)',
                'viaText' => $this->via === self::VIA_RESET
                    ? 'using a password reset link sent to this email address'
                    : 'from the account\'s Change Password page',
                'resetUrl' => route('password.request'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
