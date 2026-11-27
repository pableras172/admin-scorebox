<?php

namespace Tests\Feature;

use App\Filament\Resources\ScoreBoxUsers\Pages\ViewScoreBoxUser;
use App\Filament\Resources\ScoreBoxUsers\Tables\ScoreBoxUsersTable;
use App\Models\FirestoreUser;
use App\Models\PromotionalCode;
use App\Models\User;
use App\Services\Firestore\FirestoreResult;
use App\Services\Firestore\FirestoreUserGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class ScoreBoxUsersTableSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_search_matches_display_name_or_email(): void
    {
        $users = collect([
            new FirestoreUser(['uid' => 'u1', 'displayName' => 'Ana García', 'email' => 'ana@example.com']),
            new FirestoreUser(['uid' => 'u2', 'displayName' => 'Pedro Ruiz', 'email' => 'pedro@example.com']),
            new FirestoreUser(['uid' => 'u3', 'displayName' => 'Lucía', 'email' => 'lucia@other.com']),
        ]);

        $matchedByName = ScoreBoxUsersTable::filterUsersForSearch($users, 'garcía');
        $this->assertSame(['u1'], $matchedByName->pluck('uid')->all());

        $matchedByEmail = ScoreBoxUsersTable::filterUsersForSearch($users, 'pedro@example.com');
        $this->assertSame(['u2'], $matchedByEmail->pluck('uid')->all());

        $matchedCaseInsensitive = ScoreBoxUsersTable::filterUsersForSearch($users, 'LUCIA');
        $this->assertSame(['u3'], $matchedCaseInsensitive->pluck('uid')->all());

        $usersWithPlatform = collect([
            new FirestoreUser(['uid' => 'u1', 'displayName' => 'User One', 'email' => 'u1@example.com', 'platform' => 'android']),
            new FirestoreUser(['uid' => 'u2', 'displayName' => 'User Two', 'email' => 'u2@example.com', 'platform' => 'ios']),
        ]);
        $matchedByPlatform = ScoreBoxUsersTable::filterUsersForSearch($usersWithPlatform, 'ios');
        $this->assertSame(['u2'], $matchedByPlatform->pluck('uid')->all());
    }

    public function test_predefined_filters_reduce_the_visible_users(): void
    {
        $users = collect([
            new FirestoreUser(['uid' => 'u1', 'email' => 'ana@example.com', 'displayName' => 'Ana', 'country' => 'España', 'studyType' => 'Grado', 'isPremium' => true, 'platform' => 'android']),
            new FirestoreUser(['uid' => 'u2', 'email' => 'pedro@example.com', 'displayName' => 'Pedro', 'country' => 'México', 'studyType' => 'Máster', 'isPremium' => false, 'platform' => 'ios']),
            new FirestoreUser(['uid' => 'u3', 'email' => 'lucia@example.com', 'displayName' => 'Lucía', 'country' => 'España', 'studyType' => 'Doctorado', 'isPremium' => true, 'platform' => 'android']),
        ]);

        $filteredByCountry = ScoreBoxUsersTable::filterUsersForFilters($users, ['country' => 'España']);
        $this->assertSame(['u1', 'u3'], $filteredByCountry->pluck('uid')->all());

        $filteredByPremium = ScoreBoxUsersTable::filterUsersForFilters($users, ['isPremium' => true]);
        $this->assertSame(['u1', 'u3'], $filteredByPremium->pluck('uid')->all());

        $filteredByStudyType = ScoreBoxUsersTable::filterUsersForFilters($users, ['studyType' => 'Máster']);
        $this->assertSame(['u2'], $filteredByStudyType->pluck('uid')->all());

        $filteredByPlatform = ScoreBoxUsersTable::filterUsersForFilters($users, ['platform' => 'ios']);
        $this->assertSame(['u2'], $filteredByPlatform->pluck('uid')->all());

        $filteredByAndroid = ScoreBoxUsersTable::filterUsersForFilters($users, ['platform' => 'android']);
        $this->assertSame(['u1', 'u3'], $filteredByAndroid->pluck('uid')->all());

        $usersWithAi = collect([
            new FirestoreUser(['uid' => 'u1', 'purchasedAiScansBalance' => 100, 'freeAiScansUsed' => 3, 'proAiScansMonth' => 0]),
            new FirestoreUser(['uid' => 'u2', 'purchasedAiScansBalance' => 0, 'freeAiScansUsed' => 3, 'proAiScansMonth' => 0]),
            new FirestoreUser(['uid' => 'u3', 'purchasedAiScansBalance' => 0, 'freeAiScansUsed' => 0, 'proAiScansMonth' => 0]),
        ]);

        $filteredWithBalance = ScoreBoxUsersTable::filterUsersForFilters($usersWithAi, ['ai_status' => 'with_balance']);
        $this->assertSame(['u1'], $filteredWithBalance->pluck('uid')->all());

        $filteredExhaustedFree = ScoreBoxUsersTable::filterUsersForFilters($usersWithAi, ['ai_status' => 'exhausted_free']);
        $this->assertSame(['u1', 'u2'], $filteredExhaustedFree->pluck('uid')->all());

        $filteredNoUsage = ScoreBoxUsersTable::filterUsersForFilters($usersWithAi, ['ai_status' => 'no_usage']);
        $this->assertSame(['u3'], $filteredNoUsage->pluck('uid')->all());
    }

    public function test_view_scorebox_user_renders_without_type_error(): void
    {
        $admin = User::factory()->create();
        $mockGateway = Mockery::mock(FirestoreUserGateway::class);
        $mockGateway->shouldReceive('getById')
            ->with('user-123')
            ->andReturn(FirestoreResult::success([
                'uid' => 'user-123',
                'email' => 'musician@example.com',
                'displayName' => 'Carlos Músico',
                'isPremium' => true,
            ]));
        $this->app->instance(FirestoreUserGateway::class, $mockGateway);

        Livewire::actingAs($admin)
            ->test(ViewScoreBoxUser::class, ['record' => 'user-123'])
            ->assertSuccessful()
            ->assertSet('data.displayName', 'Carlos Músico')
            ->assertSee('Detalle del usuario Firestore');
    }

    public function test_view_scorebox_user_renders_with_assigned_promo_code(): void
    {
        $admin = User::factory()->create();
        PromotionalCode::create([
            'code' => 'PROMO-SCORE-123',
            'assigned_email' => 'musician@example.com',
            'assigned_at' => now(),
        ]);

        $mockGateway = Mockery::mock(FirestoreUserGateway::class);
        $mockGateway->shouldReceive('getById')
            ->with('user-123')
            ->andReturn(FirestoreResult::success([
                'uid' => 'user-123',
                'email' => 'musician@example.com',
                'displayName' => 'Carlos Músico',
                'isPremium' => true,
            ]));
        $this->app->instance(FirestoreUserGateway::class, $mockGateway);

        Livewire::actingAs($admin)
            ->test(ViewScoreBoxUser::class, ['record' => 'user-123'])
            ->assertSuccessful()
            ->assertSet('data.assigned_promo_code', function ($val) {
                return str_contains((string) $val, 'PROMO-SCORE-123');
            });
    }
}
