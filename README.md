# Next Generation Wealth (NGW)
### Member Management & USD Investment Review Platform

NGW is a CodeIgniter 4 application for member accounts and administrator-reviewed USD investment submissions.

## Technology Stack

- **Backend:** PHP 8.2+, CodeIgniter 4.7.6
- **Authentication:** CodeIgniter Shield
- **Database:** MySQL
- **Frontend:** Bootstrap 5, JavaScript, HTML, CSS
- **Testing:** PHPUnit
- **Deployment Target:** Windows IIS / Plesk

## Current Features

### Member Accounts
- Member registration and authentication
- Optional sponsor IDs
- Member profile, referrals, genealogy, and support tickets

### USD Investment Submissions
- Members submit an amount in USD and a payment transaction reference
- Minimum submission amount is **$100.00 USD**
- Transaction references cannot be reused
- Administrators review, approve, or reject pending submissions
- Approval activates the member profile and starts a 25-calendar-month earnings schedule
- The member's direct sponsor receives a one-time 5% of the approved investment
- The investor accrues 8% of the approved principal per calendar month, divided into daily amounts by each month's actual day count
- Daily earnings and sponsor commissions are tracked in separate wallet balances with an auditable ledger
- Wallet balances are tracked only; withdrawals are not enabled
- Submission and review events are audit logged

Daily earnings are simple (not compounded) and are based on the original approved amount. A full 25-month schedule totals up to 200% of principal, plus the one-time sponsor commission, before any external fees or losses.

## Retired Coin Features

Coin purchases, coin balances, inventory, pricing, locking, mining, legacy payout engines, and blockchain-deposit routes have been removed from the active member and administrator experience. Only the new direct-sponsor commission described above is active. Existing coin-related database tables and historical records are retained.

## Local Development

1. Clone the repository.
2. Install PHP dependencies with `composer install`.
3. Configure a local `.env` file.
4. Create the MySQL database.
5. Run `php spark migrate --all`.
6. Configure local authentication/bootstrap data using documented project commands.
7. Install the automatic daily investment earnings task by running `powershell -ExecutionPolicy Bypass -File scripts\install-investment-accrual-task.ps1`. It runs `investment:accrue-daily` at 12:05 AM daily. If rescheduled or run manually, `php spark investment:accrue-daily --date YYYY-MM-DD` may be used to catch up missed dates.
8. Start the application using `php spark serve`.

## Automated Testing

Run:

`php vendor/bin/phpunit --no-coverage`

Tests require the configured PHPUnit database to exist.

## Project Status

**Active Development — Not Production Ready**

Investment submissions are self-reported payment references and require administrator review. The application does not independently verify transfers, custody funds, or process withdrawals. Review the configured rates and applicable compliance requirements before deployment.

## Important Notice

This software calculates the configured earning and commission ledger amounts but does not verify payments, custody funds, or guarantee external payouts. Verify payments independently before approving submissions.

Never commit production credentials, private keys, wallet seed phrases, database backups, or sensitive member information.

## License

Proprietary — All rights reserved unless a separate license is explicitly provided.
