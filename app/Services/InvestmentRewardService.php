<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\MoneyMath;
use App\Models\InvestmentRewardLedgerModel;
use App\Models\SponsorRelationshipModel;
use DateTimeImmutable;
use RuntimeException;
use InvalidArgumentException;

class InvestmentRewardService
{
    private const MONTHLY_RATE_PERCENT = '8.00';
    private const SPONSOR_RATE_PERCENT = '5.00';
    private const TERM_MONTHS = 25;

    public function __construct(
        private readonly InvestmentRewardLedgerModel $ledger = new InvestmentRewardLedgerModel(),
        private readonly SponsorRelationshipModel $sponsors = new SponsorRelationshipModel(),
        private readonly AuditLogger $audit = new AuditLogger()
    ) {
    }

    public function withdrawalWindowIsOpen(?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable('now');
        $day = (int) $now->format('j');

        return $day >= 1 && $day <= 3;
    }

    public function assertWithdrawalWindowIsOpen(?DateTimeImmutable $now = null): void
    {
        if (! $this->withdrawalWindowIsOpen($now)) {
            throw new RuntimeException('Investment wallet withdrawals are available only from the 1st through the 3rd day of each month.');
        }
    }

    /**
     * @return array{amount_usd: string, entry_key: string}
     */
    public function withdrawWallet(int $memberUserId, string $amountUsd, ?DateTimeImmutable $now = null): array
    {
        $this->assertWithdrawalWindowIsOpen($now);

        if ($memberUserId <= 0) {
            throw new InvalidArgumentException('A valid member account is required.');
        }

        $amount = MoneyMath::normalize($amountUsd, 8);
        if (! MoneyMath::isPositive($amount, 8)) {
            throw new InvalidArgumentException('Withdrawal amount must be greater than zero.');
        }

        $balances = $this->ledger->walletBalances($memberUserId);
        $available = (string) $balances['daily_earnings'];
        if (MoneyMath::compare($amount, $available, 8) > 0) {
            throw new InvalidArgumentException('Withdrawal amount exceeds your available investment wallet balance.');
        }

        $investment = db_connect()->table('investment_requests')
            ->where('member_user_id', $memberUserId)
            ->where('status', 'approved')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        if ($investment === null) {
            throw new RuntimeException('No approved investment is available for this withdrawal.');
        }

        $withdrawAt = $now ?? new DateTimeImmutable('now');
        $entryKey = 'withdrawal-' . bin2hex(random_bytes(12));
        $this->credit([
            'entry_key'             => $entryKey,
            'investment_request_id' => (int) $investment['id'],
            'schedule_id'           => null,
            'member_user_id'        => $memberUserId,
            'reward_type'           => 'investment_wallet_withdrawal',
            'amount_usd'            => '-' . $amount,
            'rate_percent'          => '0.00',
            'accrual_date'          => $withdrawAt->format('Y-m-d'),
            'created_at'            => $withdrawAt->format('Y-m-d H:i:s'),
        ]);

        $this->audit->log('investment.wallet_withdrawal', $memberUserId, 'investment_request', (string) $investment['investment_ref'], [
            'amount_usd' => $amount,
        ]);

        return ['amount_usd' => $amount, 'entry_key' => $entryKey];
    }

    /**
     * Create a fixed-principal daily earnings schedule and credit the direct sponsor.
     *
     * @param array<string, mixed> $investment
     */
    public function activateForApprovedInvestment(array $investment, int $adminUserId, string $approvedAt): void
    {
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', substr($approvedAt, 0, 10));
        if ($startDate === false) {
            throw new RuntimeException('Unable to create the investment earnings schedule.');
        }

        $endMonth = $startDate->modify('first day of this month')->modify('+' . self::TERM_MONTHS . ' months');
        $endDay   = min((int) $startDate->format('d'), (int) $endMonth->format('t'));
        $endDate  = $endMonth->setDate(
            (int) $endMonth->format('Y'),
            (int) $endMonth->format('m'),
            $endDay
        );
        $now = date('Y-m-d H:i:s');

        $db = db_connect();
        $inserted = $db->table('investment_reward_schedules')->insert([
            'investment_request_id' => (int) $investment['id'],
            'member_user_id'         => (int) $investment['member_user_id'],
            'principal_amount_usd'   => (string) $investment['amount_usd'],
            'monthly_rate_percent'   => self::MONTHLY_RATE_PERCENT,
            'term_months'            => self::TERM_MONTHS,
            'start_date'             => $startDate->format('Y-m-d'),
            'end_date'               => $endDate->format('Y-m-d'),
            'created_at'             => $now,
        ]);

        if (! $inserted) {
            throw new RuntimeException('Unable to create the investment earnings schedule.');
        }
        $scheduleId = (int) $db->insertID();
        if ($scheduleId <= 0) {
            throw new RuntimeException('Unable to load the investment earnings schedule.');
        }

        $sponsor = $this->sponsors->findByMemberUserId((int) $investment['member_user_id']);
        if ($sponsor === null) {
            return;
        }

        $commission = MoneyMath::mul((string) $investment['amount_usd'], '0.05', 8);
        $this->credit([
            'entry_key'             => 'sponsor-' . (int) $investment['id'],
            'investment_request_id' => (int) $investment['id'],
            'schedule_id'           => (int) $scheduleId,
            'member_user_id'        => (int) $sponsor['sponsor_user_id'],
            'reward_type'           => 'direct_sponsor_commission',
            'amount_usd'            => $commission,
            'rate_percent'          => self::SPONSOR_RATE_PERCENT,
            'accrual_date'          => null,
            'created_at'            => $now,
        ]);

        $this->audit->log('investment.direct_sponsor_commission_credited', $adminUserId, 'investment_request', (string) $investment['investment_ref'], [
            'sponsor_user_id' => (int) $sponsor['sponsor_user_id'],
            'amount_usd'      => $commission,
        ]);
    }

    /**
     * Accrue all missing days through the requested date. Repeated runs are idempotent.
     *
     * @return array{entries_created: int, amount_usd: string}
     */
    public function accrueThrough(string $throughDate): array
    {
        $target = DateTimeImmutable::createFromFormat('!Y-m-d', $throughDate);
        if ($target === false || $target->format('Y-m-d') !== $throughDate) {
            throw new RuntimeException('Accrual date must use YYYY-MM-DD format.');
        }

        $db = db_connect();
        $schedules = $db->table('investment_reward_schedules')
            ->where('start_date <=', $throughDate)
            ->get()
            ->getResultArray();
        $entriesCreated = 0;
        $totalAmount    = '0.00000000';

        foreach ($schedules as $schedule) {
            $db->transBegin();

            try {
                $db->query(
                    'SELECT id FROM investment_reward_schedules WHERE id = ? FOR UPDATE',
                    [(int) $schedule['id']]
                );

                $lastDate = $this->ledger->latestAccrualDate((int) $schedule['id']);
                $day = DateTimeImmutable::createFromFormat(
                    '!Y-m-d',
                    $lastDate === null
                        ? (new DateTimeImmutable((string) $schedule['start_date']))->modify('+1 day')->format('Y-m-d')
                        : (new DateTimeImmutable($lastDate))->modify('+1 day')->format('Y-m-d')
                );
                $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $schedule['end_date']);
                if ($day === false || $endDate === false) {
                    throw new RuntimeException('Investment earnings schedule has an invalid date.');
                }

                while ($day <= $target && $day < $endDate) {
                    $daysInMonth = (string) $day->format('t');
                    $monthlyRate = MoneyMath::div((string) $schedule['monthly_rate_percent'], '100', 8);
                    $monthlyAmount = MoneyMath::mul(
                        (string) $schedule['principal_amount_usd'],
                        $monthlyRate,
                        8
                    );
                    $dailyAmount = MoneyMath::div($monthlyAmount, $daysInMonth, 8);

                    $this->credit([
                        'entry_key'             => 'daily-' . (int) $schedule['id'] . '-' . $day->format('Y-m-d'),
                        'investment_request_id' => (int) $schedule['investment_request_id'],
                        'schedule_id'           => (int) $schedule['id'],
                        'member_user_id'        => (int) $schedule['member_user_id'],
                        'reward_type'           => 'daily_earning',
                        'amount_usd'            => $dailyAmount,
                        'rate_percent'          => self::MONTHLY_RATE_PERCENT,
                        'accrual_date'          => $day->format('Y-m-d'),
                        'created_at'            => date('Y-m-d H:i:s'),
                    ]);

                    $entriesCreated++;
                    $totalAmount = MoneyMath::add($totalAmount, $dailyAmount, 8);
                    $day = $day->modify('+1 day');
                }

                if ($db->transStatus() === false) {
                    throw new RuntimeException('Unable to save daily investment earnings.');
                }
                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
                throw $e;
            }
        }

        return [
            'entries_created' => $entriesCreated,
            'amount_usd'      => $totalAmount,
        ];
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function credit(array $entry): void
    {
        if ($this->ledger->insert($entry) === false) {
            throw new RuntimeException('Unable to save an investment wallet entry.');
        }
    }
}
