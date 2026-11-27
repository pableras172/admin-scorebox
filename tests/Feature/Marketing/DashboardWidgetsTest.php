<?php

declare(strict_types=1);

namespace Tests\Feature\Marketing;

use App\Filament\Widgets\LatestCampaignsWidget;
use App\Filament\Widgets\UsersAndroidVsIos;
use App\Filament\Widgets\UsesScoreBox;
use App\Models\MarketingCampaign;
use App\Models\PromotionalCode;
use App\Models\User;
use App\Services\Firestore\FirestoreResult;
use App\Services\Firestore\FirestoreUserGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

final class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_scorebox_widget_renders_statistics(): void
    {
        $mockGateway = Mockery::mock(FirestoreUserGateway::class);
        $mockGateway->shouldReceive('countAll')->andReturn(FirestoreResult::success(150));
        $mockGateway->shouldReceive('countByPremiumStatus')->andReturn(FirestoreResult::success([
            'premium' => 25,
            'free' => 125,
        ]));
        $mockGateway->shouldReceive('getAiStats')->andReturn(FirestoreResult::success([
            'total_purchased_balance' => 425,
            'users_with_balance' => 8,
            'total_free_scans_used' => 30,
            'total_pro_scans_month' => 45,
            'total_scans_used' => 75,
            'active_ai_users' => 14,
            'total_users' => 150,
        ]));

        $this->app->instance(FirestoreUserGateway::class, $mockGateway);

        PromotionalCode::create([
            'code' => 'PROMO-1',
        ]);
        PromotionalCode::create([
            'code' => 'PROMO-2',
            'assigned_email' => 'user@example.com',
            'assigned_at' => now(),
        ]);

        MarketingCampaign::create([
            'subject' => 'Camp 1',
            'content' => 'Contenido',
            'status' => MarketingCampaign::STATUS_SENT,
            'is_test' => false,
            'sent_count' => 120,
        ]);

        $widget = new UsesScoreBox;
        $stats = $widget->getStats();

        $this->assertCount(5, $stats);
        $this->assertEquals('150', $stats[0]->getValue());
        $this->assertEquals('1', $stats[1]->getValue());
        $this->assertEquals('1', $stats[2]->getValue());
        $this->assertEquals('0', $stats[3]->getValue());
        $this->assertEquals('425', $stats[4]->getValue());
    }

    public function test_latest_campaigns_widget_renders_successfully(): void
    {
        $user = User::factory()->create();

        MarketingCampaign::create([
            'subject' => 'Última Campaña',
            'content' => '<p>Hola</p>',
            'status' => MarketingCampaign::STATUS_SENT,
            'is_test' => false,
        ]);

        Livewire::actingAs($user)
            ->test(LatestCampaignsWidget::class)
            ->assertSuccessful()
            ->assertSee('Última Campaña');
    }

    public function test_users_android_vs_ios_widget_renders_chart_data(): void
    {
        $mockGateway = Mockery::mock(FirestoreUserGateway::class);
        $mockGateway->shouldReceive('countByPlatform')->andReturn(FirestoreResult::success([
            'android' => 80,
            'ios' => 20,
        ]));
        $this->app->instance(FirestoreUserGateway::class, $mockGateway);

        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(UsersAndroidVsIos::class)
            ->assertSuccessful()
            ->assertSee('Usuarios Android vs iOS');
    }
}
