<?php

namespace App\Mail;

use App\Mail\Concerns\RetriesQueuedMail;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PersonalisedLearningSessionReminderMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, RetriesQueuedMail, SerializesModels;

    public function __construct(public LearningSession $session, public User $recipient) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Personalised learning session reminder: '.$this->session->course->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.personalised-learning.session-reminder');
    }

    public function attachments(): array
    {
        return [];
    }
}
