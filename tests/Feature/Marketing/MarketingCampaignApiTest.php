<?php

declare(strict_types=1);

namespace Tests\Feature\Marketing;

use App\Models\MarketingCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MarketingCampaignApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.scorebox.api_key' => 'secret-test-key']);
    }

    public function test_it_rejects_unauthorized_campaign_creation(): void
    {
        $response = $this->postJson('/api/v1/campaigns', [
            'subject' => 'Nueva versión disponible',
            'content' => '<p>Descarga la actualización</p>',
        ]);

        $response->assertStatus(401);
    }

    public function test_it_validates_required_fields_when_creating_campaign(): void
    {
        $response = $this->postJson('/api/v1/campaigns', [], [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['subject', 'content']);
    }

    public function test_it_creates_campaign_in_draft_status_ready_for_review_and_dispatch(): void
    {
        $payload = [
            'subject' => '¡Novedades en ScoreBox Pro!',
            'content' => '<p>Descubre las nuevas partituras para clarinete.</p>',
            'campaign_type' => MarketingCampaign::TYPE_STANDARD,
            'target_segment' => MarketingCampaign::SEGMENT_FREE,
            'target_platform' => MarketingCampaign::PLATFORM_ANDROID,
            'target_trial_status' => MarketingCampaign::TRIAL_STATUS_EXPIRED,
            'target_instrument' => 'Clarinete',
            'is_test' => false,
        ];

        $response = $this->postJson('/api/v1/campaigns', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'data' => [
                'subject' => '¡Novedades en ScoreBox Pro!',
                'status' => MarketingCampaign::STATUS_DRAFT,
                'target_segment' => 'free',
                'target_platform' => 'android',
                'target_trial_status' => 'trial_expired',
                'target_instrument' => 'Clarinete',
                'recipients_count' => 0,
                'sent_count' => 0,
                'failed_count' => 0,
            ],
        ]);

        $this->assertDatabaseHas('marketing_campaigns', [
            'subject' => '¡Novedades en ScoreBox Pro!',
            'status' => 'draft',
            'target_segment' => 'free',
            'target_platform' => 'android',
            'target_trial_status' => 'trial_expired',
            'sent_at' => null,
        ]);
    }

    public function test_it_lists_campaigns_and_shows_details(): void
    {
        $campaign = MarketingCampaign::factory()->create([
            'subject' => 'Campaña Existente',
            'content' => '<p>Hola Músicos</p>',
            'status' => MarketingCampaign::STATUS_DRAFT,
        ]);

        $listResponse = $this->getJson('/api/v1/campaigns', [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $listResponse->assertStatus(200);
        $listResponse->assertJsonFragment(['subject' => 'Campaña Existente']);

        $showResponse = $this->getJson("/api/v1/campaigns/{$campaign->id}", [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $showResponse->assertStatus(200);
        $showResponse->assertJson([
            'success' => true,
            'data' => [
                'id' => $campaign->id,
                'subject' => 'Campaña Existente',
            ],
        ]);
    }
}
