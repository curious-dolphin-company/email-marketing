<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

use App\Models\Campaign;
use App\Models\Subscriber;

class CampaignEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $body = '';
    public string $textBody = '';
    public string $unsubscribe_url = '';

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Campaign $campaign,
        public Subscriber $subscriber
    )
    {
        $this->subject = $this->campaign->subject;
        $this->body = $this->campaign->body;
        $isHtml = $this->campaign->template === Campaign::TEMPLATE_RICH_HTML;
        foreach (['name', 'email'] as $token) {
            $value = $this->subscriber->{$token} ?? '';
            $this->subject = str_replace("{{" . $token . "}}", $value, $this->subject);
            $this->body = str_replace("{{" . $token . "}}", $isHtml ? e($value) : $value, $this->body);
        }

        $this->unsubscribe_url = route('unsubscribe', [
            'token' => $subscriber->unsubscribe_token,
        ]);

        $unsubscribeToken = config('app.unsubscribe_url_token');
        if ($unsubscribeToken) {
            $unsubscribeUrl = $isHtml ? e($this->unsubscribe_url) : $this->unsubscribe_url;
            $this->body = str_replace("{{" . $unsubscribeToken . "}}", $unsubscribeUrl, $this->body);
        }

        $this->textBody = $isHtml ? trim(strip_tags($this->body)) : $this->body;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        if ($this->campaign->template === Campaign::TEMPLATE_RICH_HTML) {
            return new Content(
                html: 'mail.campaign-html',
                text: 'mail.campaign',
            );
        }

        return new Content(
            text: 'mail.campaign',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
