<?php

namespace App\Mail;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActivityInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Activity $activity,
        public string $activityUrl,
        public ?string $customMessage = null,
        public bool $matched = true,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[TalentSys FSKTM] You're Invited: {$this->activity->activity_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.activity-invitation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
