<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email delivery of a notification (spec §5.9). Built from the delivery
 * payload so no model needs to serialize onto the queue.
 */
class NotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $payload)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Cauce · ' . ($this->payload['title'] ?? 'Notificación'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notification', with: [
            'title' => $this->payload['title'] ?? 'Notificación',
            'body' => $this->payload['body'] ?? '',
            'url' => $this->payload['url'] ?? null,
        ]);
    }
}
