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
use App\Models\CampaignSend;

class CampaignEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $body = '';
    public string $textBody = '';
    public string $unsubscribe_url = '';
    public bool $isTest = false;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Campaign $campaign,
        public Subscriber|string $subscriber,
        public ?CampaignSend $campaignSend = null
    )
    {
        $this->isTest = is_string($subscriber);
        $this->subject = $this->campaign->subject;
        $this->body = $this->campaign->body;
        $isHtml = $this->campaign->template === Campaign::TEMPLATE_RICH_HTML;
        $values = $this->isTest
            ? ['name' => 'Test Recipient', 'email' => $subscriber]
            : ['name' => $subscriber->name ?? '', 'email' => $subscriber->email ?? ''];

        foreach ($values as $token => $value) {
            $this->subject = str_replace("{{" . $token . "}}", $value, $this->subject);
            $this->body = str_replace("{{" . $token . "}}", $isHtml ? e($value) : $value, $this->body);
        }

        $this->unsubscribe_url = $this->isTest
            ? '#test-unsubscribe'
            : route('unsubscribe', ['token' => $subscriber->unsubscribe_token]);

        $unsubscribeToken = config('app.unsubscribe_url_token');
        if ($unsubscribeToken) {
            $unsubscribeUrl = $isHtml ? e($this->unsubscribe_url) : $this->unsubscribe_url;
            $this->body = str_replace("{{" . $unsubscribeToken . "}}", $unsubscribeUrl, $this->body);
        }

        if ($isHtml && ! $this->isTest && $this->campaignSend?->open_token) {
            $pixelUrl = e(route('campaign.open', ['token' => $this->campaignSend->open_token]));
            $trackingNotice = '<p style="font-size:12px;color:#666">We use a small image to estimate email opens. Some email apps may block or preload it, so these counts can be approximate.</p>';
            $trackingPixel = '<img src="' . $pixelUrl . '" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0">';
            $trackingContent = $trackingNotice . $trackingPixel;

            if (preg_match('/<\/body\s*>/i', $this->body)) {
                $this->body = preg_replace('/<\/body\s*>/i', $trackingContent . '</body>', $this->body, 1);
            } else {
                $this->body .= $trackingContent;
            }
        }

        $this->textBody = $isHtml ? trim(strip_tags($this->body)) : $this->body;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->isTest ? '[TEST] ' : '') . $this->subject,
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
