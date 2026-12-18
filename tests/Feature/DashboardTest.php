<?php

namespace Tests\Feature;

use App\Jobs\SendCampaignEmail;
use App\Models\Campaign;
use App\Models\CampaignSend;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Active subscribers');
        $response->assertSee('Recent campaigns');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_counts_subscribers_and_campaigns(): void
    {
        $user = User::factory()->create();

        $this->createSubscriber($user, 'active@example.com', Subscriber::STATUS_ACTIVE);
        $this->createSubscriber($user, 'active2@example.com', Subscriber::STATUS_ACTIVE);
        $this->createSubscriber($user, 'gone@example.com', Subscriber::STATUS_UNSUBSCRIBED);

        $this->createCampaign($user, 'Spring Sale', Campaign::STATUS_SENT);
        $this->createCampaign($user, 'Summer Sale', Campaign::STATUS_DRAFT);
        $this->createCampaign($user, 'Autumn Sale', Campaign::STATUS_SCHEDULED);

        $stats = Livewire::actingAs($user)->test('dashboard')->instance()->getStatsProperty();

        $this->assertSame(2, $stats['activeSubscribers']);
        $this->assertSame(3, $stats['totalSubscribers']);
        $this->assertSame(1, $stats['unsubscribedSubscribers']);
        $this->assertSame(3, $stats['totalCampaigns']);
        $this->assertSame(1, $stats['draftCampaigns']);
        $this->assertSame(1, $stats['scheduledCampaigns']);
    }

    public function test_dashboard_counts_delivered_and_failed_sends(): void
    {
        $user = User::factory()->create();
        $campaign = $this->createCampaign($user, 'Spring Sale', Campaign::STATUS_SENT);
        $delivered = $this->createSubscriber($user, 'active@example.com', Subscriber::STATUS_ACTIVE);
        $bounced = $this->createSubscriber($user, 'bounced@example.com', Subscriber::STATUS_ACTIVE);

        $this->createSend($campaign, $delivered, CampaignSend::STATUS_SENT);
        $this->createSend($campaign, $bounced, CampaignSend::STATUS_FAILED);

        $stats = Livewire::actingAs($user)->test('dashboard')->instance()->getStatsProperty();

        $this->assertSame(1, $stats['sentEmails']);
        $this->assertSame(1, $stats['failedEmails']);
        $this->assertSame(50.0, $stats['deliveryRate']);
    }

    public function test_dashboard_does_not_show_data_of_other_users(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createCampaign($otherUser, 'Somebody else campaign', Campaign::STATUS_SENT);
        $this->createSubscriber($otherUser, 'else@example.com', Subscriber::STATUS_ACTIVE);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Somebody else campaign');
        $response->assertDontSee('else@example.com');
    }

    public function test_campaign_sent_at_is_recorded_when_sending_completes(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $subscriber = $this->createSubscriber($user, 'active@example.com', Subscriber::STATUS_ACTIVE);
        $campaign = $this->createCampaign($user, 'Spring Sale', Campaign::STATUS_SENDING);
        $campaign->update(['total_recipients' => 1]);

        (new SendCampaignEmail($campaign->id, $subscriber->id))->handle();

        $campaign->refresh();

        $this->assertSame(Campaign::STATUS_SENT, $campaign->status);
        $this->assertNotNull($campaign->sent_at);
    }

    protected function createSubscriber(User $user, string $email, string $status): Subscriber
    {
        return Subscriber::create([
            'user_id' => $user->id,
            'email' => $email,
            'name' => $email,
            'status' => $status,
        ]);
    }

    protected function createCampaign(User $user, string $name, string $status): Campaign
    {
        return Campaign::create([
            'user_id' => $user->id,
            'name' => $name,
            'subject' => 'Subject for ' . $name,
            'body' => 'Body for ' . $name,
            'template' => Campaign::TEMPLATE_TEXT_ONLY,
            'status' => $status,
        ]);
    }

    protected function createSend(Campaign $campaign, Subscriber $subscriber, string $status): CampaignSend
    {
        return CampaignSend::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $subscriber->id,
            'status' => $status,
        ]);
    }
}
