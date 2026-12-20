<?php

use Livewire\Component;
use App\Models\Campaign;
use App\Models\CampaignSend;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    /**
     * Window used by the rolling counters and the daily charts.
     */
    protected const PERIOD_DAYS = 30;

    /**
     * Counters shown in the stat tiles.
     *
     * campaign_sends.created_at is the send attempt time. sent_at is only
     * populated on success, so the window filters on created_at to count
     * successful and failed sends over the same period.
     */
    public function getStatsProperty(): array
    {
        $userId = Auth::id();
        $since = $this->periodStart();

        $subscribers = Subscriber::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active', [Subscriber::STATUS_ACTIVE])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as new_in_period', [$since])
            ->first();

        $sends = CampaignSend::where('created_at', '>=', $since)
            ->whereHas('campaign', fn (Builder $query) => $query->where('user_id', $userId))
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent', [CampaignSend::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed', [CampaignSend::STATUS_FAILED])
            ->first();

        $campaigns = Campaign::where('user_id', $userId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as drafts', [Campaign::STATUS_DRAFT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as scheduled', [Campaign::STATUS_SCHEDULED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sending', [Campaign::STATUS_SENDING])
            ->first();

        $sent = (int) $sends->sent;
        $failed = (int) $sends->failed;
        $active = (int) $subscribers->active;

        return [
            'activeSubscribers' => $active,
            'totalSubscribers' => (int) $subscribers->total,
            'unsubscribedSubscribers' => (int) $subscribers->total - $active,
            'newSubscribers' => (int) $subscribers->new_in_period,
            'sentEmails' => $sent,
            'failedEmails' => $failed,
            'deliveryRate' => ($sent + $failed) > 0 ? round($sent / ($sent + $failed) * 100, 1) : null,
            'totalCampaigns' => (int) $campaigns->total,
            'draftCampaigns' => (int) $campaigns->drafts,
            'scheduledCampaigns' => (int) $campaigns->scheduled,
            'sendingCampaigns' => (int) $campaigns->sending,
        ];
    }

    /**
     * Successful sends grouped per day for the chart.
     */
    public function getDailySendsProperty(): array
    {
        $userId = Auth::id();

        $rows = CampaignSend::where('status', CampaignSend::STATUS_SENT)
            ->where('created_at', '>=', $this->periodStart())
            ->whereHas('campaign', fn (Builder $query) => $query->where('user_id', $userId))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->get();

        return $this->toChartPoints($rows);
    }

    /**
     * New subscribers grouped per day for the chart.
     */
    public function getDailySubscribersProperty(): array
    {
        $rows = Subscriber::where('user_id', Auth::id())
            ->where('created_at', '>=', $this->periodStart())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->get();

        return $this->toChartPoints($rows);
    }

    public function getRecentCampaignsProperty()
    {
        return Campaign::where('user_id', Auth::id())
            ->latest()
            ->limit(5)
            ->get();
    }

    public function getUpcomingCampaignsProperty()
    {
        return Campaign::where('user_id', Auth::id())
            ->where('status', Campaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>', now())
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();
    }

    public function getRecentSubscribersProperty()
    {
        return Subscriber::where('user_id', Auth::id())
            ->latest()
            ->limit(5)
            ->get();
    }

    protected function periodStart()
    {
        return now()->subDays(self::PERIOD_DAYS - 1)->startOfDay();
    }

    /**
     * Turn grouped rows into one chart point per day of the period.
     */
    protected function toChartPoints($rows): array
    {
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->day] = (int) $row->total;
        }

        $max = $counts === [] ? 0 : max($counts);
        $max = max(1, $max);

        $points = [];

        for ($daysAgo = self::PERIOD_DAYS - 1; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo);
            $value = (int) ($counts[$date->format('Y-m-d')] ?? 0);

            $points[] = [
                'label' => $date->format('j M'),
                'value' => $value,
                'percent' => $value > 0 ? max(2, (int) round($value / $max * 100)) : 0,
            ];
        }

        return $points;
    }

};
?>

<div class="space-y-6">
    {{-- Stat tiles --}}
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat.tile
            label="{{ __('Active subscribers') }}"
            :href="route('subscribers.index')"
            :hint="__(':count new in the last :days days', ['count' => number_format($this->stats['newSubscribers']), 'days' => 30])"
        >
            {{ number_format($this->stats['activeSubscribers']) }}
        </x-stat.tile>

        <x-stat.tile
            label="{{ __('Emails sent (last 30 days)') }}"
            :hint="__(':count failed', ['count' => number_format($this->stats['failedEmails'])])"
        >
            {{ number_format($this->stats['sentEmails']) }}
        </x-stat.tile>

        <x-stat.tile
            label="{{ __('Delivery rate (last 30 days)') }}"
            :hint="__(':sent of :total attempts delivered', ['sent' => number_format($this->stats['sentEmails']), 'total' => number_format($this->stats['sentEmails'] + $this->stats['failedEmails'])])"
        >
            {{ $this->stats['deliveryRate'] !== null ? $this->stats['deliveryRate'] . '%' : '—' }}
        </x-stat.tile>

        <x-stat.tile
            label="{{ __('Campaigns') }}"
            :href="route('campaigns.index')"
            :hint="__(':scheduled scheduled · :drafts drafts', ['scheduled' => number_format($this->stats['scheduledCampaigns']), 'drafts' => number_format($this->stats['draftCampaigns'])])"
        >
            {{ number_format($this->stats['totalCampaigns']) }}
        </x-stat.tile>
    </div>

    {{-- Daily activity --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="brand-panel">
            <h3 class="font-heading text-sm font-semibold text-blue-grey">{{ __('Emails sent per day') }}</h3>
            <p class="mt-1 font-heading text-2xl font-bold tracking-tight text-navy">
                {{ number_format($this->stats['sentEmails']) }}
                <span class="text-sm font-normal text-blue-grey">{{ __('in the last 30 days') }}</span>
            </p>

            <x-chart.bar-chart
                :points="$this->dailySends"
                color="bg-aqua-dark"
                :label="__('Emails sent per day over the last 30 days')"
                :empty="__('No emails have been sent yet.')"
            />
        </div>

        <div class="brand-panel">
            <h3 class="font-heading text-sm font-semibold text-blue-grey">{{ __('New subscribers per day') }}</h3>
            <p class="mt-1 font-heading text-2xl font-bold tracking-tight text-navy">
                {{ number_format($this->stats['newSubscribers']) }}
                <span class="text-sm font-normal text-blue-grey">{{ __('in the last 30 days') }}</span>
            </p>

            <x-chart.bar-chart
                :points="$this->dailySubscribers"
                color="bg-teal-600"
                :label="__('New subscribers per day over the last 30 days')"
                :empty="__('No subscribers have been added yet.')"
            />
        </div>
    </div>

    {{-- Campaigns and audience --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 brand-panel">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-heading text-lg font-semibold text-navy">{{ __('Recent campaigns') }}</h3>
                <a href="{{ route('campaigns.index') }}" class="text-sm text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy">
                    {{ __('View all') }}
                </a>
            </div>

            @forelse ($this->recentCampaigns as $campaign)
                <div class="border-b last:border-b-0 py-3 first:pt-0">
                    <div class="flex items-center justify-between gap-4">
                        <a href="{{ route('campaigns.edit', $campaign->id) }}"
                           class="font-medium text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy truncate">
                            {{ $campaign->name }}
                        </a>
                        <x-status-badge :status="$campaign->status">
                            {{ ucfirst($campaign->status) }}
                        </x-status-badge>
                    </div>

                    <div class="mt-1 flex items-center justify-between gap-4 text-xs text-blue-grey">
                        <span>
                            @if ($campaign->isScheduled() && $campaign->scheduled_at)
                                {{ __('Scheduled for') }} {{ $campaign->scheduled_at->format('j M Y, g:i a') }}
                            @elseif ($campaign->sent_at)
                                {{ __('Sent') }} {{ $campaign->sent_at->format('j M Y, g:i a') }}
                            @else
                                {{ __('Created') }} {{ $campaign->created_at->format('j M Y') }}
                            @endif
                        </span>

                        @if ($campaign->total_recipients > 0)
                            <span class="whitespace-nowrap">
                                {{ number_format($campaign->sent_count + $campaign->failed_count) }}
                                /
                                {{ number_format($campaign->total_recipients) }}
                                {{ __('sent') }}
                            </span>
                        @endif
                    </div>

                    @if ($campaign->total_recipients > 0)
                        <div class="mt-2 w-full bg-aqua-pale rounded-full h-2 overflow-hidden">
                            <div class="bg-aqua-dark h-2 rounded-full transition-all duration-500"
                                 style="width: {{ $campaign->progress_percent }}%"></div>
                        </div>
                    @endif

                    @if ($campaign->failed_count > 0)
                        <p class="mt-1 text-xs text-red-700">
                            {{ number_format($campaign->failed_count) }} {{ __('failed') }}
                        </p>
                    @endif
                </div>
            @empty
                <p class="py-6 text-center text-sm text-blue-grey">
                    {{ __('No campaigns yet.') }}
                </p>
            @endforelse
        </div>

        <div class="space-y-6">
            <div class="brand-panel">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-heading text-lg font-semibold text-navy">{{ __('Upcoming campaigns') }}</h3>
                    <a href="{{ route('campaigns.index') }}" class="text-sm text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy">
                        {{ __('View all') }}
                    </a>
                </div>

                @forelse ($this->upcomingCampaigns as $campaign)
                    <div class="flex items-center justify-between gap-4 py-2 border-b last:border-b-0">
                        <a href="{{ route('campaigns.edit', $campaign->id) }}"
                           class="text-sm text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy truncate">
                            {{ $campaign->name }}
                        </a>
                        <span class="text-xs text-blue-grey whitespace-nowrap">
                            {{ __('in') }} {{ $campaign->scheduled_at->diffForHumans(now(), ['parts' => 2, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]) }}
                        </span>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-blue-grey">
                        {{ __('Nothing scheduled.') }}
                    </p>
                @endforelse
            </div>

            <div class="brand-panel">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-heading text-lg font-semibold text-navy">{{ __('Recent subscribers') }}</h3>
                    <a href="{{ route('subscribers.index') }}" class="text-sm text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy">
                        {{ __('View all') }}
                    </a>
                </div>

                @forelse ($this->recentSubscribers as $subscriber)
                    <div class="flex items-center justify-between gap-4 py-2 border-b last:border-b-0">
                        <div class="min-w-0">
                            <p class="truncate text-sm text-navy">
                                {{ $subscriber->name ?: $subscriber->email }}
                            </p>
                            <p class="truncate text-xs text-blue-grey">{{ $subscriber->email }}</p>
                        </div>
                        <x-status-badge :status="$subscriber->status">
                            {{ ucfirst($subscriber->status) }}
                        </x-status-badge>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-blue-grey">
                        {{ __('No subscribers yet.') }}
                    </p>
                @endforelse

                <p class="mt-4 text-xs text-blue-grey">
                    {{ __(':count unsubscribed', ['count' => number_format($this->stats['unsubscribedSubscribers'])]) }}
                </p>
            </div>
        </div>
    </div>

    {{-- Quick actions --}}
    <div class="brand-panel">
        <h3 class="text-lg font-semibold text-navy mb-4">{{ __('Quick actions') }}</h3>

        <div class="flex flex-wrap items-center gap-3">
            <x-button.primary href="{{ route('campaigns.create') }}">
                {{ __('New campaign') }}
            </x-button.primary>

            <x-button.secondary href="{{ route('subscribers.create') }}">
                {{ __('Add subscriber') }}
            </x-button.secondary>

            <x-button.secondary href="{{ route('assets.index') }}">
                {{ __('Upload asset') }}
            </x-button.secondary>

            @auth
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <input type="text" readonly
                           value="{{ route('subscribe.show', auth()->user()->public_id) }}"
                           aria-label="{{ __('Shareable subscribe link') }}"
                           onclick="this.select()"
                           class="min-w-0 flex-1 rounded-md border-blue-grey/40 bg-mist text-xs text-blue-grey sm:w-80">
                    <button type="button" x-data="{ copied: false }"
                            x-on:click="navigator.clipboard.writeText($el.dataset.url).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                            data-url="{{ route('subscribe.show', auth()->user()->public_id) }}"
                            :aria-label="copied ? 'Copied subscribe link' : 'Copy subscribe link'"
                            class="rounded-md border border-blue-grey/40 px-3 py-2 text-xs font-medium text-navy hover:bg-aqua-pale">
                        <span x-text="copied ? 'Copied' : 'Copy link'"></span>
                    </button>
                </div>
            @endauth
        </div>
    </div>
</div>
