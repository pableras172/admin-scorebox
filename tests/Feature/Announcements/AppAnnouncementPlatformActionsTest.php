<?php

declare(strict_types=1);

namespace Tests\Feature\Announcements;

use App\Models\AppAnnouncement;
use App\Services\Firestore\FirestoreAppAnnouncementGateway;
use App\Services\Firestore\FirestoreResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class AppAnnouncementPlatformActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_smart_redirect_controller_routes_android_and_ios_correctly(): void
    {
        $announcement = AppAnnouncement::create([
            'title' => 'Valora ScoreBox',
            'firestore_id' => 'valorar_scorebox',
            'action_type' => AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC,
            'action_text_android' => 'Valorar en Google Play',
            'action_url_android' => 'https://play.google.com/store/apps/details?id=com.events.mymusicalscores',
            'action_text_ios' => 'Valorar en App Store',
            'action_url_ios' => 'https://apps.apple.com/app/scorebox/id123456789',
            'action_url' => 'https://scorebox.app',
            'is_active' => true,
        ]);

        // Android User Agent
        $androidResponse = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36',
        ])->get('/r/valorar_scorebox');

        $androidResponse->assertRedirect('https://play.google.com/store/apps/details?id=com.events.mymusicalscores');

        // iOS User Agent
        $iosResponse = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        ])->get('/r/valorar_scorebox');

        $iosResponse->assertRedirect('https://apps.apple.com/app/scorebox/id123456789');

        // Desktop User Agent (Fallback)
        $desktopResponse = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ])->get('/r/valorar_scorebox');

        $desktopResponse->assertRedirect('https://play.google.com/store/apps/details?id=com.events.mymusicalscores');
    }

    public function test_sync_to_firestore_includes_platform_fields_and_smart_url(): void
    {
        $mockGateway = Mockery::mock(FirestoreAppAnnouncementGateway::class);
        $mockGateway->shouldReceive('save')
            ->once()
            ->with(Mockery::on(function (array $payload): bool {
                return $payload['target_platform'] === 'all'
                    && $payload['action_type'] === 'platform_specific'
                    && $payload['action_text_android'] === 'Valorar en Google Play'
                    && $payload['action_url_android'] === 'market://details?id=com.events.mymusicalscores'
                    && $payload['action_text_ios'] === 'Valorar en App Store'
                    && $payload['action_url_ios'] === 'https://apps.apple.com/app/id999'
                    && str_contains($payload['action_url'], '/r/valorar_app_test');
            }), 'valorar_app_test')
            ->andReturn(FirestoreResult::success());

        $this->app->instance(FirestoreAppAnnouncementGateway::class, $mockGateway);

        $announcement = AppAnnouncement::create([
            'title' => 'Valorar App Test',
            'firestore_id' => 'valorar_app_test',
            'target_platform' => AppAnnouncement::PLATFORM_ALL,
            'action_type' => AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC,
            'action_text_android' => 'Valorar en Google Play',
            'action_url_android' => 'market://details?id=com.events.mymusicalscores',
            'action_text_ios' => 'Valorar en App Store',
            'action_url_ios' => 'https://apps.apple.com/app/id999',
            'is_active' => true,
        ]);

        $this->assertTrue($announcement->syncToFirestore());
    }
}
