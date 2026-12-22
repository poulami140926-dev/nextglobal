<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MemberProfileModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AdminSidebarConsolidationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = null;

    private int $adminUserId;
    private int $memberUserId;

    protected function setUp(): void
    {
        parent::setUp();

        $platform = config('Platform');
        $platform->adminEmail     = 'admin@test.local';
        $platform->adminPassword  = 'AdminPass123!';
        $platform->adminName      = 'Test Admin';
        $platform->rootSponsorId  = 'ROOT0001';
        $platform->memberIdPrefix = 'NGW';
        $platform->memberIdStartNumber = 981234;

        $this->seed(\App\Database\Seeds\RootSponsorSeeder::class);
        $this->adminUserId = (int) model(MemberProfileModel::class)->findByMemberId('ROOT0001')->user_id;
        $member = service('registrationService')->register([
            'member_name' => 'Sidebar Test Member',
            'sponsor_id'  => 'ROOT0001',
            'mobile'      => '9876543210',
            'email'       => 'sidebar-member@example.com',
            'password'    => 'Password123!',
        ]);
        $this->memberUserId = (int) $member['user']->id;
    }

    protected function tearDown(): void
    {
        if (auth()->loggedIn()) {
            auth()->logout();
        }

        parent::tearDown();
    }

    private function loginAs(int $userId): void
    {
        $user = model(UserModel::class)->findById($userId);
        $this->assertNotNull($user);
        auth()->login($user);
    }

    public function testAdminDashboardAndInvestmentReviewPageLoad(): void
    {
        $this->loginAs($this->adminUserId);

        $this->get('admin/dashboard')->assertOK()->assertSee('Pending investment reviews');
        $this->get('admin/investments')->assertOK()->assertSee('Investment Reviews');
    }

    public function testLegacyCoinPagesRedirectToInvestmentPages(): void
    {
        $this->loginAs($this->adminUserId);
        $this->get('admin/coins/inventory')->assertRedirectTo(site_url('admin/investments'));

        auth()->logout();
        $this->loginAs($this->memberUserId);
        $this->get('member/buy-coins')->assertRedirectTo(site_url('member/investments'));
    }

    public function testMemberDashboardAndInvestmentPageLoad(): void
    {
        $this->loginAs($this->memberUserId);

        $this->get('member/dashboard')->assertOK()->assertSee('Approved investment total');
        $this->get('member/investments')->assertOK()->assertSee('Submit an Investment');
    }
}
