<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MemberProfileModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use InvalidArgumentException;

/**
 * @internal
 */
final class InvestmentWorkflowTest extends CIUnitTestCase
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

        putenv('platform.adminEmail=admin@test.local');
        putenv('platform.adminPassword=AdminPass123!');
        putenv('platform.adminName=Test Admin');
        putenv('platform.rootSponsorId=ROOT0001');
        putenv('platform.memberIdPrefix=NGW');
        putenv('platform.memberIdStartNumber=981234');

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
            'member_name' => 'Investment Test Member',
            'sponsor_id'  => 'ROOT0001',
            'mobile'      => '9876543210',
            'email'       => 'investment-test@example.com',
            'password'    => 'Password123!',
        ]);
        $this->memberUserId = (int) $member['user']->id;
    }

    public function testInvestmentBelowMinimumIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The minimum investment is $100.00.');

        service('investmentService')->submit($this->memberUserId, '99.99', 'PAYMENT-REF-LOW');
    }

    public function testApprovedInvestmentRecordsUsdWithoutCreatingCoinPurchase(): void
    {
        $investment = service('investmentService')->submit(
            $this->memberUserId,
            '100.50',
            'PAYMENT-REF-APPROVE'
        );

        $approved = service('investmentService')->review(
            (string) $investment['investment_ref'],
            $this->adminUserId,
            'approved'
        );

        $this->assertSame('approved', $approved['status']);
        $this->assertSame('100.50', $approved['amount_usd']);
        $this->assertSame(
            'active',
            model(MemberProfileModel::class)->findByUserId($this->memberUserId)->account_status
        );
        $this->assertSame('100.50', service('investmentService')->memberSummary($this->memberUserId)['approved_total']);

        $ledger = model(\App\Models\InvestmentRewardLedgerModel::class);
        $this->assertSame('5.02500000', $ledger->walletBalances($this->adminUserId)['sponsor_commissions']);
        $schedule = db_connect()->table('investment_reward_schedules')
            ->where('investment_request_id', (int) $investment['id'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($schedule);
        $this->assertSame('8.00', $schedule['monthly_rate_percent']);
        $this->assertSame(25, (int) $schedule['term_months']);

        $this->assertSame(0, $ledger->where('member_user_id', $this->memberUserId)
            ->where('reward_type', 'daily_earning')
            ->countAllResults());

        $firstAccrualDate = (new \DateTimeImmutable((string) $schedule['start_date']))->modify('+1 day')->format('Y-m-d');
        $firstAccrual = service('investmentRewardService')->accrueThrough($firstAccrualDate);
        $this->assertSame(1, $firstAccrual['entries_created']);
        $repeatAccrual = service('investmentRewardService')->accrueThrough($firstAccrualDate);
        $this->assertSame(0, $repeatAccrual['entries_created']);

        $this->assertSame(
            0,
            db_connect()->table('coin_purchase_requests')->where('member_user_id', $this->memberUserId)->countAllResults()
        );
    }

    public function testInvestmentWithdrawalWindowIsOnlyDaysOneThroughThree(): void
    {
        $rewards = service('investmentRewardService');

        $this->assertTrue($rewards->withdrawalWindowIsOpen(new \DateTimeImmutable('2026-12-01')));
        $this->assertTrue($rewards->withdrawalWindowIsOpen(new \DateTimeImmutable('2026-12-03')));
        $this->assertFalse($rewards->withdrawalWindowIsOpen(new \DateTimeImmutable('2026-12-04')));
        $this->assertFalse($rewards->withdrawalWindowIsOpen(new \DateTimeImmutable('2026-12-31')));

        $this->expectException(\RuntimeException::class);
        $rewards->withdrawWallet(
            $this->memberUserId,
            '1.00',
            new \DateTimeImmutable('2026-12-04')
        );
    }

    public function testInvestmentWithdrawalHasItsOwnMemberPage(): void
    {
        $user = model(UserModel::class)->findById($this->memberUserId);
        $this->assertNotNull($user);
        auth()->login($user);

        $response = $this->get('member/investments/withdraw');

        $response->assertOK();
        $response->assertSee('Withdraw Earnings');
        $response->assertSee('member/investments/withdraw', false);
    }

    public function testInvestmentPaymentSettingsStoreTronAddress(): void
    {
        $settings = service('investmentPaymentSettingsService')->save(
            'TRX address in provider format',
            null,
            false,
            $this->adminUserId
        );

        $this->assertSame('TRX address in provider format', $settings['tron_usdt_address']);
    }

    public function testPaymentTransactionReferenceCannotBeReused(): void
    {
        service('investmentService')->submit($this->memberUserId, '100.00', 'PAYMENT-REF-DUPLICATE');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('This transaction reference has already been submitted.');

        service('investmentService')->submit($this->memberUserId, '200.00', 'payment-ref-duplicate');
    }

    public function testRejectedInvestmentDoesNotActivateMember(): void
    {
        $investment = service('investmentService')->submit(
            $this->memberUserId,
            '100.00',
            'PAYMENT-REF-REJECT'
        );

        $rejected = service('investmentService')->review(
            (string) $investment['investment_ref'],
            $this->adminUserId,
            'rejected',
            'Reference could not be verified.'
        );

        $this->assertSame('rejected', $rejected['status']);
        $this->assertSame(
            'inactive',
            model(MemberProfileModel::class)->findByUserId($this->memberUserId)->account_status
        );
    }

    public function testMemberCanSubmitInvestmentThroughMemberRoute(): void
    {
        $user = model(UserModel::class)->findById($this->memberUserId);
        $this->assertNotNull($user);
        auth()->login($user);

        $response = $this->post('member/investments', [
            'amount_usd'            => '150.00',
            'transaction_reference' => 'PAYMENT-REF-ROUTE',
        ]);

        $response->assertRedirectTo(site_url('member/investments'));
        $this->assertSame(1, db_connect()->table('investment_requests')
            ->where('member_user_id', $this->memberUserId)
            ->countAllResults());
    }
}
