<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInvestmentRewards extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'investment_request_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'member_user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'principal_amount_usd' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,2',
            ],
            'monthly_rate_percent' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'default'    => '8.00',
            ],
            'term_months' => [
                'type'       => 'SMALLINT',
                'unsigned'   => true,
                'default'    => 25,
            ],
            'start_date' => [
                'type' => 'DATE',
            ],
            'end_date' => [
                'type' => 'DATE',
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('investment_request_id');
        $this->forge->addKey(['start_date', 'end_date']);
        $this->forge->addForeignKey('investment_request_id', 'investment_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('member_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('investment_reward_schedules', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'entry_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'investment_request_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'schedule_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'member_user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'reward_type' => [
                'type'       => 'ENUM',
                'constraint' => ['daily_earning', 'direct_sponsor_commission', 'investment_wallet_withdrawal'],
            ],
            'amount_usd' => [
                'type'       => 'DECIMAL',
                'constraint' => '26,8',
            ],
            'rate_percent' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
            ],
            'accrual_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('entry_key');
        $this->forge->addKey(['member_user_id', 'created_at']);
        $this->forge->addKey(['schedule_id', 'accrual_date']);
        $this->forge->addForeignKey('investment_request_id', 'investment_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('schedule_id', 'investment_reward_schedules', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('member_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('investment_reward_ledger', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('investment_reward_ledger', true);
        $this->forge->dropTable('investment_reward_schedules', true);
    }
}
