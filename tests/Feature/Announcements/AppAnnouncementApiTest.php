<?php

declare(strict_types=1);

namespace Tests\Feature\Announcements;

use App\Models\AppAnnouncement;
use App\Services\Firestore\FirestoreAppAnnouncementGateway;
use App\Services\Firestore\FirestoreResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class AppAnnouncementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.scorebox.api_key' => 'secret-test-key']);
    }

    public function test_it_rejects_unauthorized_announcement_creation(): void
    {
        $response = $this->postJson('/api/v1/announcements', [
            'title' => 'Aviso no autorizado',
        ]);

        $response->assertStatus(401);
    }

    public function test_it_creates_announcement_and_forces_it_to_be_unpublished_inactive(): void
    {
        $mockGateway = Mockery::mock(FirestoreAppAnnouncementGateway::class);
        $mockGateway->shouldReceive('save')
            ->once()
            ->with(Mockery::on(function (array $payload): bool {
                return $payload['enabled'] === false
                    && $payload['title'] === 'Mantenimiento Programado';
            }), Mockery::any())
            ->andReturn(FirestoreResult::success());

        $this->app->instance(FirestoreAppAnnouncementGateway::class, $mockGateway);

        $payload = [
            'title' => 'Mantenimiento Programado',
            'message' => 'El servidor estará en mantenimiento este domingo a las 02:00 AM.',
            'type' => AppAnnouncement::TYPE_WARNING,
            'target_platform' => AppAnnouncement::PLATFORM_ALL,
            'action_type' => AppAnnouncement::ACTION_TYPE_UNIFIED,
            'action_text' => 'Más información',
            'action_url' => 'https://scorebox.pro/blog/mantenimiento',
            'is_active' => true, // Attempt to activate directly, must be forced to false!
        ];

        $response = $this->postJson('/api/v1/announcements', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'data' => [
                'title' => 'Mantenimiento Programado',
                'type' => 'warning',
                'is_active' => false, // Strictly unpublished!
            ],
        ]);

        $this->assertDatabaseHas('app_announcements', [
            'title' => 'Mantenimiento Programado',
            'type' => 'warning',
            'is_active' => false,
        ]);
    }

    public function test_it_creates_platform_specific_announcement_unpublished(): void
    {
        $mockGateway = Mockery::mock(FirestoreAppAnnouncementGateway::class);
        $mockGateway->shouldReceive('save')
            ->once()
            ->andReturn(FirestoreResult::success());

        $this->app->instance(FirestoreAppAnnouncementGateway::class, $mockGateway);

        $payload = [
            'title' => 'Descuento Especial Primavera',
            'message' => 'Consigue tu suscripción anual con un 30% de descuento.',
            'type' => AppAnnouncement::TYPE_PROMO,
            'action_type' => AppAnnouncement::ACTION_TYPE_PLATFORM_SPECIFIC,
            'action_text_android' => 'Abrir Google Play',
            'action_url_android' => 'https://play.google.com/store/apps/details?id=com.scorebox',
            'action_text_ios' => 'Abrir App Store',
            'action_url_ios' => 'https://apps.apple.com/app/scorebox/id123456',
        ];

        $response = $this->postJson('/api/v1/announcements', $payload, [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'data' => [
                'title' => 'Descuento Especial Primavera',
                'is_active' => false,
                'action_type' => 'platform_specific',
            ],
        ]);

        $this->assertDatabaseHas('app_announcements', [
            'title' => 'Descuento Especial Primavera',
            'is_active' => false,
            'action_type' => 'platform_specific',
        ]);
    }

    public function test_it_lists_announcements_and_shows_details(): void
    {
        $announcement = AppAnnouncement::factory()->create([
            'title' => 'Aviso en Borrador',
            'is_active' => false,
        ]);

        $listResponse = $this->getJson('/api/v1/announcements', [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $listResponse->assertStatus(200);
        $listResponse->assertJsonFragment(['title' => 'Aviso en Borrador']);

        $showResponse = $this->getJson("/api/v1/announcements/{$announcement->id}", [
            'X-ScoreBox-Api-Key' => 'secret-test-key',
        ]);

        $showResponse->assertStatus(200);
        $showResponse->assertJson([
            'success' => true,
            'data' => [
                'id' => $announcement->id,
                'title' => 'Aviso en Borrador',
                'is_active' => false,
            ],
        ]);
    }
}
