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
    protected $usage       = 'investment:accrue-daily [--date YYYY-MM-DD]';
    protected $options     = [
        '--date' => 'Optional accrual target date (default: current date).',
    ];

    public function run(array $params)
    {
        if (config('ClientDemo')->enabled) {
            CLI::error('Investment earnings are disabled in client demo mode.');

            return 1;
        }

        $targetDate = trim((string) (CLI::getOption('date') ?? ''));
        $result = service('investmentRewardService')->accrueThrough(
            $targetDate !== '' ? $targetDate : date('Y-m-d')
        );
        CLI::write(
            'Daily entries created: ' . $result['entries_created']
            . ' | Total accrued: $' . $result['amount_usd'],
            'green'
        );

        return 0;
    }
}
