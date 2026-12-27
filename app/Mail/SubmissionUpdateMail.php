<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Tells a student, lecturer or coordinator that a proof submission has
 * reached a new review step.
 */
class SubmissionUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $details  Labelled facts shown under the message.
     * @param  list<string>  $items  Submissions listed in a summary email.
     */
    public function __construct(
        public User $user,
        public string $heading,
        public string $messageText,
        public string $actionUrl,
        public string $actionText,
        public array $details = [],
        public array $items = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[TalentSys FSKTM] '.Str::squish($this->heading),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.submission-update',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
