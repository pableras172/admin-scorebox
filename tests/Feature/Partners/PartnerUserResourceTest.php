<?php

declare(strict_types=1);

namespace Tests\Feature\Partners;

use App\Filament\Resources\PartnerUsers\PartnerUserResource;
use App\Models\Partner;
use App\Models\PartnerUser;
use App\Services\Firestore\FirestorePartnerGateway;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class PartnerUserResourceTest extends TestCase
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

    public function test_partner_user_creation_and_association(): void
    {
        $partner = Partner::create([
            'partner_id' => 'conservatorio_sevilla',
            'name' => 'Conservatorio Superior de Sevilla',
            'contact_email' => 'sevilla@conservatorio.es',
            'commission_rate' => 0.15,
            'is_active' => true,
        ]);

        $user = PartnerUser::create([
            'partner_id' => $partner->partner_id,
            'name' => 'Director Conservatorio',
            'email' => 'director@conservatorio.es',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('partner_users', [
            'email' => 'director@conservatorio.es',
            'partner_id' => 'conservatorio_sevilla',
        ]);

        $this->assertEquals($partner->partner_id, $user->partner->partner_id);
        $this->assertEquals('Conservatorio Superior de Sevilla', $user->partner->name);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_partner_user_panel_access(): void
    {
        $partner = Partner::create([
            'partner_id' => 'academia_valencia',
            'name' => 'Academia Valencia',
            'contact_email' => 'valencia@academia.es',
            'commission_rate' => 0.10,
            'is_active' => true,
        ]);

        $activeUser = PartnerUser::create([
            'partner_id' => $partner->partner_id,
            'name' => 'Usuario Activo',
            'email' => 'activo@academia.es',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $inactiveUser = PartnerUser::create([
            'partner_id' => $partner->partner_id,
            'name' => 'Usuario Inactivo',
            'email' => 'inactivo@academia.es',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $partnerPanel = Filament::getPanel('partner');
        $adminPanel = Filament::getPanel('admin');

        $this->assertTrue($activeUser->canAccessPanel($partnerPanel));
        $this->assertFalse($inactiveUser->canAccessPanel($partnerPanel));

        // Partner users should not have access to admin panel
        $this->assertFalse($activeUser->canAccessPanel($adminPanel));
    }

    public function test_resource_labels_and_navigation(): void
    {
        $this->assertEquals('Afiliación y Partners', PartnerUserResource::getNavigationGroup());
        $this->assertEquals('Usuarios de Partners', PartnerUserResource::getNavigationLabel());
        $this->assertEquals(3, PartnerUserResource::getNavigationSort());
    }
}
