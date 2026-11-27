<?php

declare(strict_types=1);

namespace Tests\Feature\Partners;

use App\Filament\Partner\Widgets\PartnerRecentRedemptionsWidget;
use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use App\Services\Firestore\FirestoreClientFactory;
use App\Services\Firestore\FirestorePartnerGateway;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class PartnerFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_model_creation_and_attributes(): void
    {
        $mockGateway = Mockery::mock(FirestorePartnerGateway::class);
        $mockGateway->shouldReceive('syncPartner')->byDefault()->andReturn(true);
        $mockGateway->shouldReceive('syncPromoCode')->byDefault()->andReturn(true);
        $this->app->instance(FirestorePartnerGateway::class, $mockGateway);

        $partner = Partner::create([
            'partner_id' => 'tienda_harmony',
            'name' => 'Instrumentos Harmony',
            'logo_url' => 'partners/logos/harmony.png',
            'contact_email' => 'contacto@harmonymadrid.es',
            'commission_rate' => 0.25,
            'total_redemptions' => 10,
            'total_conversions' => 2,
            'total_commission_earned_eur' => 7.50,
            'pending_payout_eur' => 7.50,
            'is_active' => true,
        ]);

        $this->assertSame('tienda_harmony', $partner->partner_id);
        $this->assertSame('25%', $partner->commission_percent);
        $this->assertSame(20.0, $partner->conversion_rate);
        $this->assertStringContainsString('storage/partners/logos/harmony.png', (string) $partner->logo_full_url);
    }

    public function test_promo_code_code_is_normalized_to_uppercase(): void
    {
        $mockGateway = Mockery::mock(FirestorePartnerGateway::class);
        $mockGateway->shouldReceive('syncPartner')->andReturn(true);
        $mockGateway->shouldReceive('syncPromoCode')->andReturn(true);
        $this->app->instance(FirestorePartnerGateway::class, $mockGateway);

        $partner = Partner::create([
            'partner_id' => 'academia_test',
            'name' => 'Academia Test',
            'contact_email' => 'test@academia.es',
        ]);

        $code = PartnerPromoCode::create([
            'code' => '  harmony90  ',
            'partner_id' => $partner->partner_id,
            'partner_name' => $partner->name,
            'trial_days' => 90,
            'max_uses' => 100,
            'current_uses' => 0,
            'is_active' => true,
        ]);

        $this->assertSame('HARMONY90', $code->code);
        $this->assertTrue($code->isValid());
        $this->assertFalse($code->isExpired());
        $this->assertFalse($code->hasReachedMaxUses());
    }

    public function test_partner_user_panel_access_rules(): void
    {
        $mockGateway = Mockery::mock(FirestorePartnerGateway::class);
        $mockGateway->shouldReceive('syncPartner')->byDefault()->andReturn(true);
        $mockGateway->shouldReceive('syncPromoCode')->byDefault()->andReturn(true);
        $this->app->instance(FirestorePartnerGateway::class, $mockGateway);

        $partner = Partner::create([
            'partner_id' => 'partner_login_test',
            'name' => 'Partner Login Test',
            'contact_email' => 'login@test.com',
            'is_active' => true,
        ]);

        $partnerUser = PartnerUser::create([
            'partner_id' => $partner->partner_id,
            'name' => 'Manager',
            'email' => 'login@test.com',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $partnerPanel = Panel::make()->id('partner');
        $adminPanel = Panel::make()->id('admin');

        $this->assertTrue($partnerUser->canAccessPanel($partnerPanel));
        $this->assertFalse($partnerUser->canAccessPanel($adminPanel));

        // When partner is deactivated, access should be blocked
        $partner->update(['is_active' => false]);
        $partnerUser->refresh();
        $this->assertFalse($partnerUser->canAccessPanel($partnerPanel));
    }

    public function test_email_obfuscation_in_recent_redemptions_widget(): void
    {
        $obfuscated = PartnerRecentRedemptionsWidget::obfuscateEmail('musico@gmail.com');
        $this->assertSame('m****o@gmail.com', $obfuscated);

        $blank = PartnerRecentRedemptionsWidget::obfuscateEmail(null);
        $this->assertSame('Músico ScoreBox', $blank);
    }

    public function test_firestore_partner_gateway_sync_payload_structure(): void
    {
        $doc = Mockery::mock();
        $doc->shouldReceive('set')->once()->with(Mockery::on(function (array $data) {
            return $data['partnerId'] === 'tienda_test'
                && $data['name'] === 'Tienda Test'
                && $data['commissionRate'] === 0.25;
        }), ['merge' => true]);

        $collection = Mockery::mock();
        $collection->shouldReceive('document')->with('tienda_test')->andReturn($doc);

        $client = Mockery::mock();
        $client->shouldReceive('collection')->with('partners')->andReturn($collection);

        $factory = Mockery::mock(FirestoreClientFactory::class);
        $factory->shouldReceive('make')->andReturn($client);

        $gateway = new FirestorePartnerGateway($factory);

        $partner = new Partner([
            'partner_id' => 'tienda_test',
            'name' => 'Tienda Test',
            'contact_email' => 'test@tienda.com',
            'commission_rate' => 0.25,
            'total_redemptions' => 0,
            'total_conversions' => 0,
            'total_commission_earned_eur' => 0.0,
            'pending_payout_eur' => 0.0,
            'is_active' => true,
        ]);

        $this->assertTrue($gateway->syncPartner($partner));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
