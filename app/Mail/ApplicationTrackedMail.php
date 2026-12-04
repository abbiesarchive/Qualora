<?php

namespace App\Mail;

use App\Models\UserApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationTrackedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public UserApplication $application,
        public bool $isStatusUpdate = false,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $scholarshipName = $this->application->scholarship?->name ?? __('Scholarship');

        $subject = $this->isStatusUpdate
            ? __('Application status updated: :name', ['name' => $scholarshipName])
            : __('Application tracked: :name', ['name' => $scholarshipName]);

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $scholarship = $this->application->scholarship;

        return new Content(
            view: 'emails.application-tracked',
            with: [
                'user' => $this->application->user,
                'scholarship' => $scholarship,
                'application' => $this->application,
                'isStatusUpdate' => $this->isStatusUpdate,
                'scholarshipUrl' => $scholarship ? route('scholarships.show', $scholarship) : route('scholarships.index'),
                'dashboardUrl' => route('dashboard'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
