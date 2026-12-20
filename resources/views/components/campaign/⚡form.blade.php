<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\CampaignSend;
use App\Jobs\SendCampaignEmail;
use App\Mail\CampaignEmail;


new class extends Component
{
    public ?Campaign $campaign = null;

    public string $name = '';
    public string $subject = '';
    public string $body = '';
    public string $template = Campaign::TEMPLATE_TEXT_ONLY;
    public ?string $scheduled_at = null;

    public ?int $savedCampaignId = null;
    public bool $showPreview = false;
    public string $previewHtml = '';
    public string $displayBodyPreviewHtml = '';
    public string $previewSubject = '';
    public bool $showTestEmailDialog = false;
    public string $testRecipients = '';

    public function mount(?int $campaignId = null): void
    {
        if ($campaignId) {
            $campaign = Campaign::where('id', $campaignId)
                ->where('user_id', Auth::id())
                ->firstOrFail();
    
            $this->campaign = $campaign;
            $this->populateData($campaign);
        }
    }
    
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'template' => ['required', 'in:' . Campaign::TEMPLATE_TEXT_ONLY . ',' . Campaign::TEMPLATE_RICH_HTML],
            'body' => ['required', 'string', 'max:1000000'],
        ];
    }

    public function populateData($campaign) : void
    {
        \Log::debug(['campaign' => $campaign]);
        $this->name = $campaign->name;
        $this->subject = $campaign->subject;
        $this->template = $campaign->template;
        $this->body = $campaign->body;
        $this->scheduled_at = $campaign->scheduled_at;
        $this->displayBodyPreviewHtml = $this->renderPreviewHtml($this->body, $this->template);
    }

    public function save(): void
    {
        $this->validate();

        if ($this->template === Campaign::TEMPLATE_RICH_HTML && ! $this->hasUnsubscribeUrlToken()) {
            $this->addError('body', $this->unsubscribeTokenValidationMessage());
            return;
        }

        if ($this->campaign) {
            $this->campaign->name = $this->name;
            $this->campaign->subject = $this->subject;
            $this->campaign->template = $this->template;
            $this->campaign->body = $this->body;
            $this->campaign->scheduled_at = $this->scheduled_at;
            if ($this->campaign->status == Campaign::STATUS_DRAFT && $this->campaign->scheduled_at) {
                $this->campaign->status = Campaign::STATUS_SCHEDULED;
            }
            $this->campaign->save();

            session()->flash('success', 'Campaign updated successfully.');
        } else {
            $this->campaign = $campaign = Campaign::create([
                'user_id' => Auth::id(),
                'name' => $this->name,
                'subject' => $this->subject,
                'template' => $this->template,
                'body' => $this->body,
                'scheduled_at' => $this->scheduled_at,
                'status' => $this->scheduled_at ? Campaign::STATUS_SCHEDULED : Campaign::STATUS_DRAFT,
            ]);

            $this->savedCampaignId = $campaign->id;
            $this->populateData($campaign);

            session()->flash('created', 'Campaign created successfully.');
        }
    }

    protected function hasUnsubscribeUrlToken(): bool
    {
        $token = config('app.unsubscribe_url_token');

        return is_string($token)
            && $token !== ''
            && str_contains($this->body, '{{' . $token . '}}');
    }

    protected function unsubscribeTokenValidationMessage(): string
    {
        $token = config('app.unsubscribe_url_token');

        return $token
            ? "Rich HTML campaigns must include the {{" . $token . "}} unsubscribe URL token."
            : 'Rich HTML campaigns cannot be saved because the unsubscribe URL token is not configured.';
    }

    public function getCampaignReportProperty(): array
    {
        if (! $this->campaign) {
            return ['sent' => 0, 'failed' => 0, 'tracked' => 0, 'opens' => 0, 'open_rate' => 0];
        }

        $sends = CampaignSend::where('campaign_id', $this->campaign->id);
        $sent = (clone $sends)->where('status', CampaignSend::STATUS_SENT)->count();
        $failed = (clone $sends)->where('status', CampaignSend::STATUS_FAILED)->count();
        $tracked = (clone $sends)->where('status', CampaignSend::STATUS_SENT)->whereNotNull('open_token')->count();
        $opens = (clone $sends)->where('status', CampaignSend::STATUS_SENT)
            ->whereNotNull('open_token')
            ->whereNotNull('opened_at')
            ->count();

        return [
            'sent' => $sent,
            'failed' => $failed,
            'tracked' => $tracked,
            'opens' => $opens,
            'open_rate' => $tracked > 0 ? round(($opens / $tracked) * 100, 1) : 0,
        ];
    }

    public function preview(): void
    {
        $this->previewSubject = str_replace(
            ['{{name}}', '{{email}}'],
            ['Alex Example', 'alex@example.com'],
            $this->subject
        );

        $this->previewHtml = $this->renderPreviewHtml($this->body, $this->template);
        $this->showPreview = true;
    }

    protected function renderPreviewHtml(string $source, string $template): string
    {
        $body = str_replace(
            ['{{name}}', '{{email}}', '{{' . config('app.unsubscribe_url_token') . '}}'],
            [e('Alex Example'), e('alex@example.com'), '#unsubscribe'],
            $source
        );

        if ($template === Campaign::TEMPLATE_RICH_HTML) {
            $content = $body;
        } else {
            $content = '<div style="white-space: pre-wrap">' . e($body) . '</div>';
        }

        $hasHtmlDoctype = $template === Campaign::TEMPLATE_RICH_HTML
            && preg_match('/^(?:\xEF\xBB\xBF)?\s*<!doctype\s+html\b/i', $body) === 1;

        return $hasHtmlDoctype
            ? $body
            : '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0;padding:24px;font:16px/1.5 Arial,sans-serif;color:#1f2937}img{max-width:100%;height:auto}</style></head><body>'
                . $content
                . '</body></html>';
    }

    public function closePreview(): void
    {
        $this->showPreview = false;
    }

    public function openTestEmailDialog(): void
    {
        $this->resetValidation('testRecipients');
        $this->showTestEmailDialog = true;
    }

    public function closeTestEmailDialog(): void
    {
        $this->showTestEmailDialog = false;
        $this->testRecipients = '';
        $this->resetValidation('testRecipients');
    }

    public function sendTestEmail(): void
    {
        $this->validate();

        if ($this->template === Campaign::TEMPLATE_RICH_HTML && ! $this->hasUnsubscribeUrlToken()) {
            $this->addError('body', $this->unsubscribeTokenValidationMessage());
            return;
        }

        $emails = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $this->testRecipients)),
            fn (string $email): bool => $email !== ''
        )));

        if ($emails === []) {
            $this->addError('testRecipients', 'Enter at least one email address.');
            return;
        }

        $invalidEmails = array_filter($emails, fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) === false);
        if ($invalidEmails !== []) {
            $this->addError('testRecipients', 'Check the email addresses and separate each one with a comma.');
            return;
        }

        $campaign = new Campaign([
            'name' => $this->name,
            'subject' => $this->subject,
            'body' => $this->body,
            'template' => $this->template,
        ]);
        $sent = [];
        $failed = [];

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(new CampaignEmail($campaign, $email));
                $sent[] = $email;
            } catch (\Throwable $exception) {
                Log::error('Failed to send campaign test email', [
                    'email' => $email,
                    'error' => $exception->getMessage(),
                ]);
                $failed[] = $email;
            }
        }

        if ($failed === []) {
            session()->flash('success', 'Test email sent to ' . count($sent) . ' address' . (count($sent) === 1 ? '' : 'es') . '.');
            $this->closeTestEmailDialog();
            return;
        }

        session()->flash('error', count($sent) . ' test email' . (count($sent) === 1 ? '' : 's') . ' sent; could not send to: ' . implode(', ', $failed) . '.');
    }

    public function createAnother(): void
    {
        $this->reset([
            'name',
            'subject',
            'template',
            'body',
            'scheduled_at',
            'savedCampaignId',
        ]);
    }

    public function retryFailed(): void
    {
        $this->campaign->refresh();

        if ($this->campaign->template === Campaign::TEMPLATE_RICH_HTML && ! $this->campaign->hasUnsubscribeUrlToken()) {
            session()->flash('error', $this->unsubscribeTokenValidationMessage());
            return;
        }
    
        $failedSends = CampaignSend::where('campaign_id', $this->campaign->id)
            ->where('status', 'failed')
            ->get();
    
        if ($failedSends->isEmpty()) {
            return;
        }
    
        $this->campaign->scheduled_at = now();
        $this->campaign->status = Campaign::STATUS_SENDING;
        $this->campaign->failed_count = 0;
        $this->campaign->save();
        $this->populateData($this->campaign);
    
        foreach ($failedSends as $send) {
            SendCampaignEmail::dispatch(
                $send->campaign_id,
                $send->subscriber_id
            );
        }
    
        session()->flash('success', 'Retrying failed emails.');
    }
    
}

?>

<div>
    @if (session()->has('created'))
        <x-message severity="success" class="mb-4">
            {{ session('created') }}
        </x-message>
        
    @elseif (session()->has('success'))
        <x-message severity="success" class="mb-4">
            {{ session('success') }}
        </x-message>
    @elseif (session()->has('error'))
        <x-message severity="danger" class="mb-4">
            {{ session('error') }}
        </x-message>
    @endif

    <form wire:submit="save" class="space-y-6">
        @if ((!$campaign || $campaign->isEditable()) && !session()->has('created'))
            {{-- Name --}}
            <div>
                <x-input.label for="name">{{ __('Campaign name') }}</x-input.label>
                <x-input.text id="name" class="block mt-1 w-full" wire:model.defer="name" autofocus />
                <x-input.error :messages="$errors->get('name')" class="mt-1" />
            </div>

            {{-- Subject --}}
            <div>
                <x-input.label for="subject">{{ __('Email subject') }}</x-input.label>
                <x-input.text id="subject" class="block mt-1 w-full" wire:model.defer="subject" />
                <x-input.error :messages="$errors->get('subject')" class="mt-1" />
            </div>

            {{-- Body --}}
            <div>
                <x-input.label for="body">{{ __('Email body') }}</x-input.label>

                <div class="grid sm:grid-cols-2 gap-2 mb-2">
                    <x-input.radio id="template-text-only" wire:model.live="template" value="text-only" >{{ __('Text only') }}</x-input.radio>
                    <x-input.radio id="template-rich-html" wire:model.live="template" value="rich-html" >{{ __('Rich HTML') }}</x-input.radio>
<!--                   <label for="hs-radio-in-form" class="flex items-center p-3 w-full bg-layer border border-layer-line rounded-lg text-sm focus:border-primary-focus focus:ring-primary-focus">
                    <input type="radio" wire:model.defer="template" value="text-only" class="shrink-0 size-4 bg-transparent border-line-3 rounded-full shadow-2xs text-primary focus:ring-0 focus:ring-offset-0 checked:bg-primary-checked checked:border-primary-checked disabled:opacity-50 disabled:pointer-events-none" id="hs-radio-in-form">
                    <span class="text-sm ms-3 text-muted-foreground-1">{{ __('Text only') }}</span>
                  </label>

                  <label for="hs-radio-checked-in-form" class="flex items-center p-3 w-full bg-layer border border-layer-line rounded-lg text-sm focus:border-primary-focus focus:ring-primary-focus">
                    <input type="radio" wire:model.defer="template" value="rich-html" class="shrink-0 size-4 bg-transparent border-line-3 rounded-full shadow-2xs text-primary focus:ring-0 focus:ring-offset-0 checked:bg-primary-checked checked:border-primary-checked disabled:opacity-50 disabled:pointer-events-none" id="hs-radio-checked-in-form" checked>
                    <span class="text-sm ms-3 text-muted-foreground-1">{{ __('Rich HTML') }}</span>
                  </label>
 -->                </div>

                @if ($template === \App\Models\Campaign::TEMPLATE_RICH_HTML)
                    <div class="overflow-hidden rounded-lg border border-aqua-pale bg-mist">
                        <div class="flex items-center justify-between border-b border-aqua-pale bg-aqua-pale/50 px-3 py-2 font-heading text-xs font-semibold text-navy">
                            <span>HTML source</span>
                            <span>HTML</span>
                        </div>
                        <textarea
                            id="body"
                            wire:model.defer="body"
                            rows="16"
                            spellcheck="false"
                            autocapitalize="off"
                            autocomplete="off"
                            class="block w-full resize-y border-0 bg-mist px-4 py-3 font-mono text-sm leading-6 text-navy placeholder-blue-grey focus:ring-0"
                            placeholder="&lt;h1&gt;Hello &#123;&#123;name&#125;&#125;&lt;/h1&gt;"
                        ></textarea>
                    </div>
                    <p class="mt-2 text-sm text-blue-grey">Write HTML directly. Use &#123;&#123;name&#125;&#125;, &#123;&#123;email&#125;&#125;, and your unsubscribe token in the message.</p>
                    <p class="mt-1 text-sm text-blue-grey">Sent HTML emails include a small image to estimate opens and a notice for recipients. Email apps may block or preload it.</p>
                @else
                    <x-input.textarea
                        id="body"
                        wire:model.defer="body"
                        rows="10"
                        class="w-full"
                    ></x-input.textarea>
                @endif
                <x-input.error :messages="$errors->get('body')" class="mt-1" />
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-button.secondary type="button" wire:click="preview">
                        Preview email
                    </x-button.secondary>
                    <x-button.secondary type="button" wire:click="openTestEmailDialog">
                        Send test email
                    </x-button.secondary>
                </div>
            </div>

            {{-- Scheduled At --}}
            <div>
                <x-input.label for="scheduled_at">{{ __('Scheduled at') }}</x-input.label>
                <x-input.text 
                    id="scheduled_at" 
                    class="block mt-1 w-full" 
                    type="datetime-local"
                    step="60"
                    wire:model.defer="scheduled_at" />
                <x-input.error :messages="$errors->get('scheduled_at')" class="mt-1" />
            </div>
        @else
            {{-- Name --}}
            <div>
                <x-input.label>Campaign name</x-input.label>
                <p class="mt-1 text-navy">{{ $campaign->name }}</p>
            </div>

            {{-- Subject --}}
            <div>
                <x-input.label>Email subject</x-input.label>
                <p class="mt-1 text-navy">{{ $campaign->subject }}</p>
            </div>

            {{-- Body --}}
            <div>
                <x-input.label>Email body</x-input.label>
                @if ($campaign->template === \App\Models\Campaign::TEMPLATE_RICH_HTML)
                    <iframe
                        title="Rendered campaign email"
                        sandbox=""
                        srcdoc="{{ $displayBodyPreviewHtml }}"
                        class="mt-1 min-h-[420px] w-full rounded-lg border border-aqua-pale bg-white"
                    ></iframe>
                @else
                    <div class="mt-1 rounded-lg border border-aqua-pale bg-mist p-4">
                        <p class="whitespace-pre-wrap text-navy">{{ $campaign->body }}</p>
                    </div>
                @endif
            </div>

            {{-- Scheduled At --}}
            <div>
                <x-input.label>Scheduled at</x-input.label>
                <p class="mt-1 text-navy">
                    @if ($campaign->scheduled_at)
                        {{ $campaign->scheduled_at }}
                        ({{ $campaign->scheduled_at->diffForHumans(now(), ['parts' => 2]) }})
                    @else
                        {{ __('Not scheduled') }}
                    @endif
                </p>
            </div>
        
            {{-- Status --}}
            <div>
                <x-input.label>Status</x-input.label>
                <p class="mt-1">
                    <x-status-badge :status="$campaign->status">
                        {{ ucfirst($campaign->status) }}
                    </x-status-badge>
                </p>
            </div>
            @if ($campaign->isSending())
                <div wire:poll.2s>
                
                    <div class="mt-2 space-y-1">
                        <div class="text-sm text-blue-grey">
                            Sending… {{ $campaign->sent_count + $campaign->failed_count }}
                            / {{ $campaign->total_recipients }}
                        </div>

                        {{-- Progress bar --}}
                        <div class="w-full bg-aqua-pale rounded-full h-2 overflow-hidden">
                            <div
                                class="bg-aqua-dark h-2 rounded-full transition-all duration-500"
                                style="width: {{ $campaign->progress_percent }}%"
                            ></div>
                        </div>

                        @if ($campaign->failed_count > 0)
                            <div class="text-sm text-red-700">
                                {{ $campaign->failed_count }} failed
                            </div>
                        @endif
                    </div>
                
                </div>
            @endif

            @if (in_array($campaign->status, [Campaign::STATUS_SENT, Campaign::STATUS_FAILED], true))
                @php($report = $this->campaignReport)
                <section class="rounded-xl border border-aqua-pale bg-mist p-5" aria-labelledby="campaign-report-title">
                    <h3 id="campaign-report-title" class="font-heading text-lg font-semibold text-navy">Campaign report</h3>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-lg border border-aqua-pale bg-white p-4 shadow-card">
                            <p class="font-heading text-sm font-semibold text-blue-grey">Sent</p>
                            <p class="mt-1 font-heading text-2xl font-bold text-navy">{{ number_format($report['sent']) }}</p>
                        </div>
                        <div class="rounded-lg border border-aqua-pale bg-white p-4 shadow-card">
                            <p class="font-heading text-sm font-semibold text-blue-grey">Failed</p>
                            <p class="mt-1 font-heading text-2xl font-bold text-navy">{{ number_format($report['failed']) }}</p>
                        </div>
                        @if ($campaign->template === Campaign::TEMPLATE_RICH_HTML)
                            <div class="rounded-lg border border-aqua-pale bg-white p-4 shadow-card">
                                <p class="font-heading text-sm font-semibold text-blue-grey">Unique tracked opens</p>
                                <p class="mt-1 font-heading text-2xl font-bold text-navy">{{ number_format($report['opens']) }}</p>
                            </div>
                            <div class="rounded-lg border border-aqua-pale bg-white p-4 shadow-card">
                                <p class="font-heading text-sm font-semibold text-blue-grey">Tracked open rate</p>
                                <p class="mt-1 font-heading text-2xl font-bold text-navy">{{ number_format($report['open_rate'], 1) }}%</p>
                            </div>
                        @endif
                    </div>
                    @if ($campaign->template === Campaign::TEMPLATE_RICH_HTML)
                        <p class="mt-3 text-sm text-blue-grey">
                            @if ($report['tracked'] > 0)
                                Open rate is based on {{ number_format($report['tracked']) }} successfully sent email{{ $report['tracked'] === 1 ? '' : 's' }} with tracking enabled.
                            @else
                                No sends in this campaign have open tracking data. Tracking applies to HTML emails sent after this feature is enabled.
                            @endif
                            Opens are estimates: email apps may block or preload the tracking image.
                        </p>
                    @else
                        <p class="mt-3 text-sm text-blue-grey">Open tracking is available for HTML campaigns only.</p>
                    @endif
                </section>
            @endif
        @endif

        {{-- Actions --}}
        <div class="flex flex-wrap items-center gap-3">
            @if (session()->has('created'))
            <x-button.primary type="button" wire:click="createAnother">
                Create another campaign
            </x-button.primary>

            <x-button.secondary href="/campaigns/{{ $savedCampaignId }}/">
                Edit campaign
            </x-button.secondary>

            <x-button.secondary href="/campaigns">
                View all campaigns
            </x-button.secondary>
            @else
                @if (!$campaign)

                    <x-button.primary> Create campaign </x-button.primary>

                @elseif($campaign->isEditable())

                    <x-button.primary> Update campaign </x-button.primary>

                @elseif($campaign->isFailed())

                    <x-button.danger
                        type="button"
                        wire:click="retryFailed"
                        wire:confirm="Are you sure to retry the failed sends?"
                    >
                        {{ __('Retry send') }}
                    </x-button.danger>

                @endif

                <x-button.secondary href="/campaigns"> {{ __('Close') }} </x-button.secondary>

            @endif
        </div>


    </form>

    @if ($showPreview)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-navy/60 p-4" role="dialog" aria-modal="true" aria-label="Email preview" wire:keydown.escape="closePreview">
            <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-start justify-between border-b border-aqua-pale px-5 py-4">
                    <div>
                        <h2 class="font-heading text-lg font-semibold text-navy">Email preview</h2>
                        <p class="mt-1 text-sm text-blue-grey"><span class="font-medium text-navy">Subject:</span> {{ $previewSubject }}</p>
                    </div>
                    <button type="button" wire:click="closePreview" class="rounded-md px-2 py-1 text-2xl leading-none text-blue-grey hover:bg-mist hover:text-navy" aria-label="Close preview">&times;</button>
                </div>
                <iframe title="Rendered email preview" sandbox="" srcdoc="{{ $previewHtml }}" class="min-h-[60vh] w-full flex-1 border-0 bg-white"></iframe>
                <div class="flex justify-end border-t border-aqua-pale px-5 py-3">
                    <x-button.primary type="button" wire:click="closePreview">Back to editing</x-button.primary>
                </div>
            </div>
        </div>
    @endif

    @if ($showTestEmailDialog)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-navy/60 p-4" role="dialog" aria-modal="true" aria-label="Send test email" wire:keydown.escape="closeTestEmailDialog">
            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">
                <form wire:submit="sendTestEmail">
                    <div class="border-b border-aqua-pale px-5 py-4">
                        <h2 class="font-heading text-lg font-semibold text-navy">Send a test email</h2>
                        <p class="mt-1 text-sm text-blue-grey">Enter one or more email addresses, separated by commas. Each person receives a separate message.</p>
                    </div>
                    <div class="space-y-2 px-5 py-4">
                        <x-input.label for="testRecipients">Email addresses</x-input.label>
                        <x-input.textarea id="testRecipients" wire:model="testRecipients" rows="3" class="w-full" placeholder="you@example.com, teammate@example.com" />
                        <x-input.error :messages="$errors->get('testRecipients')" />
                        <p class="text-xs text-blue-grey">Test messages use “Test Recipient” for the &#123;&#123;name&#125;&#125; placeholder and have a [TEST] subject prefix. Unsubscribe links are inactive.</p>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-aqua-pale px-5 py-3">
                        <x-button.secondary type="button" wire:click="closeTestEmailDialog">Cancel</x-button.secondary>
                        <x-button.primary wire:loading.attr="disabled">Send test</x-button.primary>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
