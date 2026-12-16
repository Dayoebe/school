<?php

namespace App\Mail;

use App\Mail\Concerns\RetriesQueuedMail;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PersonalisedLearningRequestMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, RetriesQueuedMail, SerializesModels;

    public function __construct(
        public LearningRequest $learningRequest,
        public User $recipient,
        public string $event,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Personalised Learning: '.($this->learningRequest::STATUSES[$this->learningRequest->status] ?? 'Request update'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.personalised-learning.request-status');
    }

    public function attachments(): array
    {
        return [];
    }
}
