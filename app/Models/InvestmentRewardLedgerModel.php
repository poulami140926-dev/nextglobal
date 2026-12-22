<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class InvestmentRewardLedgerModel extends Model
{
    protected $table            = 'investment_reward_ledger';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'entry_key',
        'investment_request_id',
        'schedule_id',
        'member_user_id',
        'reward_type',
        'amount_usd',
        'rate_percent',
        'accrual_date',
        'created_at',
    ];

    /**
     * @return array{daily_earnings: string, sponsor_commissions: string}
     */
    public function walletBalances(int $memberUserId): array
    {
        $rows = db_connect()->table($this->table)
            ->select('reward_type, SUM(amount_usd) AS balance_usd')
            ->where('member_user_id', $memberUserId)
            ->groupBy('reward_type')
            ->get()
            ->getResultArray();

        $balances = [
            'daily_earnings'     => '0.00000000',
            'sponsor_commissions' => '0.00000000',
        ];

        foreach ($rows as $row) {
            if ($row['reward_type'] === 'daily_earning') {
                $balances['daily_earnings'] = (string) ($row['balance_usd'] ?? '0.00000000');
            } elseif ($row['reward_type'] === 'direct_sponsor_commission') {
                $balances['sponsor_commissions'] = (string) ($row['balance_usd'] ?? '0.00000000');
            }
        }

        return $balances;
    }

    public function latestAccrualDate(int $scheduleId): ?string
    {
        $row = $this->where('schedule_id', $scheduleId)
            ->where('reward_type', 'daily_earning')
            ->where('accrual_date IS NOT NULL', null, false)
            ->orderBy('accrual_date', 'DESC')
            ->first();

        return $row === null ? null : (string) $row['accrual_date'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forMember(int $memberUserId, int $limit = 25): array
    {
        return $this->select('investment_reward_ledger.*, investment_requests.investment_ref')
            ->join('investment_requests', 'investment_requests.id = investment_reward_ledger.investment_request_id')
            ->where('investment_reward_ledger.member_user_id', $memberUserId)
        ->orderBy('investment_reward_ledger.id', 'DESC')
            ->findAll($limit);
    }
}
