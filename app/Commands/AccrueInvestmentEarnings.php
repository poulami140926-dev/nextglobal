<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AccrueInvestmentEarnings extends BaseCommand
{
    protected $group       = 'Investment';
    protected $name        = 'investment:accrue-daily';
    protected $description = 'Accrue missing daily earnings for approved USD investments.';
    protected $usage       = 'investment:accrue-daily';

    public function run(array $params)
    {
        if (config('ClientDemo')->enabled) {
            CLI::error('Investment earnings are disabled in client demo mode.');

            return 1;
        }

        $result = service('investmentRewardService')->accrueThrough(date('Y-m-d'));
        CLI::write(
            'Daily entries created: ' . $result['entries_created']
            . ' | Total accrued: $' . $result['amount_usd'],
            'green'
        );

        return 0;
    }
}
