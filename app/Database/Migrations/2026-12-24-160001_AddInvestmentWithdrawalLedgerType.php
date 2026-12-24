<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInvestmentWithdrawalLedgerType extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('investment_reward_ledger')) {
            return;
        }

        $this->db->query(
            "ALTER TABLE investment_reward_ledger MODIFY reward_type ENUM('daily_earning','direct_sponsor_commission','investment_wallet_withdrawal') NOT NULL"
        );
    }

    public function down(): void
    {
        if (! $this->db->tableExists('investment_reward_ledger')) {
            return;
        }

        $this->db->query(
            "ALTER TABLE investment_reward_ledger MODIFY reward_type ENUM('daily_earning','direct_sponsor_commission') NOT NULL"
        );
    }
}
