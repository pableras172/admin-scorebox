<?php

declare(strict_types=1);

namespace Tests\Feature\Partners;

use App\Filament\Partner\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use App\Services\Firestore\FirestorePartnerGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class PartnerSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $mockGateway = Mockery::mock(FirestorePartnerGateway::class);
        $mockGateway->shouldReceive('syncPartner')->byDefault()->andReturn(true);
        $mockGateway->shouldReceive('syncPromoCode')->byDefault()->andReturn(true);
        $mockGateway->shouldReceive('deletePartner')->byDefault()->andReturn(true);
        $mockGateway->shouldReceive('deletePromoCode')->byDefault()->andReturn(true);
        $this->app->instance(FirestorePartnerGateway::class, $mockGateway);
    }

    public function test_partner_scoped_query_isolates_promo_codes(): void
    {
        $partner1 = Partner::create([
            'partner_id' => 'conservatorio_sevilla',
            'name' => 'Conservatorio de Sevilla',
            'contact_email' => 'sevilla@test.es',
            'commission_rate' => 0.20,
            'is_active' => true,
        ]);

        $user1 = PartnerUser::create([
            'partner_id' => $partner1->partner_id,
            'name' => 'Director Sevilla',
            'email' => 'sevilla@test.es',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $partner2 = Partner::create([
            'partner_id' => 'tienda_madrid',
            'name' => 'Tienda Madrid',
            'contact_email' => 'madrid@test.es',
            'commission_rate' => 0.25,
            'is_active' => true,
        ]);

        PartnerPromoCode::create([
            'code' => 'SEVILLA90',
            'partner_id' => $partner1->partner_id,
            'partner_name' => $partner1->name,
            'trial_days' => 90,
            'max_uses' => 100,
            'is_active' => true,
        ]);

        PartnerPromoCode::create([
            'code' => 'MADRID30',
            'partner_id' => $partner2->partner_id,
            'partner_name' => $partner2->name,
            'trial_days' => 30,
            'max_uses' => 50,
            'is_active' => true,
        ]);

        // Act as user 1
        Auth::guard('partner')->setUser($user1);

        $query = PartnerPromoCodeResource::getEloquentQuery();
        $this->assertSame(1, $query->count());
        $this->assertSame('SEVILLA90', $query->first()->code);
    }

    public function test_partner_can_activate_and_deactivate_coupon(): void
    {
        $partner = Partner::create([
            'partner_id' => 'academia_valencia',
            'name' => 'Academia Valencia',
            'contact_email' => 'valencia@test.es',
            'commission_rate' => 0.15,
            'is_active' => true,
        ]);

        $code = PartnerPromoCode::create([
            'code' => 'VALENCIA60',
            'partner_id' => $partner->partner_id,
            'partner_name' => $partner->name,
            'trial_days' => 60,
            'max_uses' => 200,
            'is_active' => true,
        ]);

        $this->assertTrue($code->is_active);

        // Deactivate
        $code->update(['is_active' => false]);
        $this->assertFalse($code->fresh()->is_active);

        // Reactivate
        $code->update(['is_active' => true]);
        $this->assertTrue($code->fresh()->is_active);
    }

    public function test_partner_contact_and_profile_fields_saved(): void
    {
        $partner = Partner::create([
            'partner_id' => 'escuela_bilbao',
            'name' => 'Escuela de Música Bilbao',
            'contact_email' => 'bilbao@test.es',
            'commission_rate' => 0.20,
            'is_active' => true,
        ]);

        $partner->update([
            'phone' => '+34 944 123 456',
            'website' => 'https://www.musica-bilbao.com',
            'address' => 'Gran Vía 45',
            'city' => 'Bilbao',
            'postal_code' => '48011',
            'country' => 'España',
            'logo_url' => 'partners/logos/bilbao.png',
        ]);

        $fresh = $partner->fresh();
        $this->assertSame('+34 944 123 456', $fresh->phone);
        $this->assertSame('https://www.musica-bilbao.com', $fresh->website);
        $this->assertSame('Gran Vía 45', $fresh->address);
        $this->assertSame('Bilbao', $fresh->city);
        $this->assertSame('48011', $fresh->postal_code);
        $this->assertSame('España', $fresh->country);
        $this->assertStringContainsString('storage/partners/logos/bilbao.png', (string) $fresh->logo_full_url);
    }

    public function test_partner_dashboard_and_profile_routes_render_without_missing_route_error(): void
    {
        $partner = Partner::create([
            'partner_id' => 'conservatorio_malaga',
            'name' => 'Conservatorio de Málaga',
            'contact_email' => 'malaga@test.es',
            'commission_rate' => 0.20,
            'is_active' => true,
        ]);

        $user = PartnerUser::create([
            'partner_id' => $partner->partner_id,
            'name' => 'Director Málaga',
            'email' => 'malaga@test.es',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user, 'partner')
            ->get(route('filament.partner.pages.dashboard'));

        $response->assertSuccessful();

        $profileResponse = $this->actingAs($user, 'partner')
            ->get(route('filament.partner.auth.profile'));

        $profileResponse->assertSuccessful();
        $profileResponse->assertSee('Perfil de la Entidad');
        $profileResponse->assertSee('Mis Códigos');
    }
}
