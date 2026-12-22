<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InvestmentRequestModel;
use App\Models\MemberProfileModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use InvalidArgumentException;
use RuntimeException;

class InvestmentService
{
    public const MINIMUM_AMOUNT_USD = '100.00';

    public function __construct(
        private readonly InvestmentRequestModel $investments = new InvestmentRequestModel(),
        private readonly MemberProfileModel $profiles = new MemberProfileModel(),
        private readonly AuditLogger $audit = new AuditLogger(),
        private readonly InvestmentRewardService $rewards = new InvestmentRewardService()
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function submit(int $memberUserId, string $amount, string $transactionReference): array
    {
        if ($memberUserId <= 0) {
            throw new InvalidArgumentException('A valid member account is required.');
        }

        $profile = $this->profiles->findByUserId($memberUserId);
        if ($profile === null) {
            throw new InvalidArgumentException('Member profile was not found.');
        }

        $amount = $this->normalizeAmount($amount);
        $transactionReference = trim($transactionReference);
        if (mb_strlen($transactionReference) < 3 || mb_strlen($transactionReference) > 128
            || preg_match('/[\x00-\x1F\x7F]/', $transactionReference) === 1
        ) {
            throw new InvalidArgumentException('Enter a valid payment transaction reference (3–128 characters).');
        }

        $referenceKey = strtoupper((string) preg_replace('/\s+/', '', $transactionReference));
        if ($this->investments->where('transaction_reference_key', $referenceKey)->first() !== null) {
            throw new InvalidArgumentException('This transaction reference has already been submitted.');
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $investmentRef = 'INV' . strtoupper(bin2hex(random_bytes(6)));

        $db->transBegin();
        try {
            $inserted = $db->table('investment_requests')->insert([
                'investment_ref'             => $investmentRef,
                'member_user_id'              => $memberUserId,
                'member_id'                   => (string) $profile->member_id,
                'amount_usd'                  => $amount,
                'transaction_reference'       => $transactionReference,
                'transaction_reference_key'   => $referenceKey,
                'status'                      => 'pending',
                'requested_at'                => $now,
                'created_at'                  => $now,
                'updated_at'                  => $now,
            ]);

            if (! $inserted) {
                throw new RuntimeException('Unable to save the investment request.');
            }

            $this->audit->log('investment.submitted', $memberUserId, 'investment_request', $investmentRef, [
                'amount_usd' => $amount,
            ]);

            if ($db->transStatus() === false) {
                throw new RuntimeException('Unable to save the investment request.');
            }
            $db->transCommit();
        } catch (DatabaseException $e) {
            $db->transRollback();
            if (str_contains(strtolower($e->getMessage()), 'duplicate entry')) {
                throw new InvalidArgumentException('This transaction reference has already been submitted.');
            }
            throw $e;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->investments->findByRef($investmentRef)
            ?? throw new RuntimeException('Investment was recorded but could not be loaded.');
    }

    /**
     * @return array{approved_total: string, pending_count: int, request_count: int}
     */
    public function memberSummary(int $memberUserId): array
    {
        $db = db_connect();
        $sum = $db->table('investment_requests')
            ->selectSum('amount_usd', 'approved_total')
            ->where('member_user_id', $memberUserId)
            ->where('status', 'approved')
            ->get()
            ->getRowArray();

        return [
            'approved_total' => (string) ($sum['approved_total'] ?? '0.00'),
            'pending_count'  => $this->investments->where('member_user_id', $memberUserId)->where('status', 'pending')->countAllResults(),
            'request_count'  => $this->investments->where('member_user_id', $memberUserId)->countAllResults(),
        ];
    }

    /**
     * @return array{pending_count: int, approved_count: int, rejected_count: int, approved_total: string}
     */
    public function adminSummary(): array
    {
        $sum = db_connect()->table('investment_requests')
            ->selectSum('amount_usd', 'approved_total')
            ->where('status', 'approved')
            ->get()
            ->getRowArray();

        return [
            'pending_count'  => $this->investments->countByStatus('pending'),
            'approved_count' => $this->investments->countByStatus('approved'),
            'rejected_count' => $this->investments->countByStatus('rejected'),
            'approved_total' => (string) ($sum['approved_total'] ?? '0.00'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function review(string $investmentRef, int $adminUserId, string $decision, string $note = ''): array
    {
        if ($adminUserId <= 0) {
            throw new InvalidArgumentException('An administrator is required.');
        }
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Invalid investment decision.');
        }

        $note = trim($note);
        if ($decision === 'rejected' && (mb_strlen($note) < 3 || mb_strlen($note) > 500)) {
            throw new InvalidArgumentException('Enter a rejection reason between 3 and 500 characters.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $row = $db->query(
                'SELECT * FROM investment_requests WHERE investment_ref = ? FOR UPDATE',
                [$investmentRef]
            )->getRowArray();
            if ($row === null) {
                throw new InvalidArgumentException('Investment request was not found.');
            }
            if ((string) $row['status'] !== 'pending') {
                throw new InvalidArgumentException('Only pending investment requests can be reviewed.');
            }

            $now = date('Y-m-d H:i:s');
            $db->table('investment_requests')
                ->where('id', (int) $row['id'])
                ->update([
                    'status'      => $decision,
                    'review_note' => $decision === 'rejected' ? $note : null,
                    'reviewed_by' => $adminUserId,
                    'reviewed_at' => $now,
                    'updated_at'  => $now,
                ]);

            if ($decision === 'approved') {
                $profile = $db->table('member_profiles')
                    ->where('user_id', (int) $row['member_user_id'])
                    ->get()
                    ->getRowArray();
                if ($profile === null) {
                    throw new RuntimeException('Member profile was not found during investment approval.');
                }

                $profileUpdate = [
                    'account_status' => 'active',
                    'updated_at'     => $now,
                ];
                if ($profile['activated_at'] === null) {
                    $profileUpdate['activated_at'] = $now;
                }

                $updated = $db->table('member_profiles')
                    ->where('user_id', (int) $row['member_user_id'])
                    ->update($profileUpdate);
                if ($updated === false) {
                    throw new RuntimeException('Unable to activate the member account.');
                }

                $this->rewards->activateForApprovedInvestment($row, $adminUserId, $now);
            }

            $this->audit->log('investment.' . $decision, $adminUserId, 'investment_request', $investmentRef, [
                'member_id' => (string) $row['member_id'],
                'amount_usd' => (string) $row['amount_usd'],
                'review_note' => $decision === 'rejected' ? $note : null,
            ]);

            if ($db->transStatus() === false) {
                throw new RuntimeException('Unable to save the investment review.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->investments->findByRef($investmentRef)
            ?? throw new RuntimeException('Investment was reviewed but could not be loaded.');
    }

    private function normalizeAmount(string $amount): string
    {
        $amount = trim($amount);
        if (preg_match('/^(\d{1,16})(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('Enter an amount in USD with up to two decimal places.');
        }

        $whole = ltrim($matches[1], '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($matches[2] ?? '', 2, '0');

        if ((int) $whole < 100) {
            throw new InvalidArgumentException('The minimum investment is $100.00.');
        }

        return $whole . '.' . $fraction;
    }
}
