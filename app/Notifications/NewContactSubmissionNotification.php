<?php

namespace App\Notifications;

use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewContactSubmissionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ContactSubmission $submission,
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
        return (new MailMessage)
            ->subject('New Contact Inquiry: '.$this->submission->subject)
            ->greeting('New Website Inquiry Received')
            ->line('From: '.$this->submission->name.' ('.$this->submission->email.')')
            ->when(
                $this->submission->company !== null && $this->submission->company !== '',
                fn (MailMessage $mail): MailMessage => $mail->line('Company: '.$this->submission->company)
            )
            ->when(
                $this->submission->phone !== null && $this->submission->phone !== '',
                fn (MailMessage $mail): MailMessage => $mail->line('Phone: '.$this->submission->phone)
            )
            ->line('Message:')
            ->line($this->submission->message)
            ->action('Open Contact Inbox', route('admin.contacts.show', $this->submission));
    }
}
