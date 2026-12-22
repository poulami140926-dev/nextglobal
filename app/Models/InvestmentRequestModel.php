<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class InvestmentRequestModel extends Model
{
    protected $table            = 'investment_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'investment_ref',
        'member_user_id',
        'member_id',
        'amount_usd',
        'transaction_reference',
        'transaction_reference_key',
        'status',
        'review_note',
        'reviewed_by',
        'requested_at',
        'reviewed_at',
        'created_at',
        'updated_at',
    ];

    public function findByRef(string $ref): ?array
    {
        return $this->where('investment_ref', $ref)->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forMember(int $memberUserId, int $perPage = 20): array
    {
        return $this->where('member_user_id', $memberUserId)
            ->orderBy('id', 'DESC')
            ->paginate($perPage);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function adminList(?string $status = null, ?string $search = null, int $perPage = 20): array
    {
        $this->select('investment_requests.*, member_profiles.member_name')
            ->join('member_profiles', 'member_profiles.user_id = investment_requests.member_user_id');

        if ($status !== null && $status !== '') {
            $this->where('investment_requests.status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $this->groupStart()
                ->like('investment_requests.investment_ref', $term)
                ->orLike('investment_requests.member_id', $term)
                ->orLike('member_profiles.member_name', $term)
                ->orLike('investment_requests.transaction_reference', $term)
                ->groupEnd();
        }

        return $this->orderBy('investment_requests.id', 'DESC')->paginate($perPage);
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->where('status', $status)->countAllResults();
    }
}
