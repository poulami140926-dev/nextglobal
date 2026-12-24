<?= $this->extend('layouts/member') ?>
<?= $this->section('content') ?>
<?php $readOnly = ! empty($supportViewMode); ?>
<?php
$walletBalances = $walletBalances ?? ['daily_earnings' => '0.00000000', 'sponsor_commissions' => '0.00000000'];
$walletRows = $walletRows ?? [];
$paymentSettings = $paymentSettings ?? ['tron_usdt_address' => '', 'qr_stored_name' => null, 'qr_mime' => null];
$paymentQrUrl = $paymentQrUrl ?? null;
$withdrawalWindowOpen = service('investmentRewardService')->withdrawalWindowIsOpen();
$withdrawalWindowMessage = $withdrawalWindowOpen
    ? 'Investment wallet withdrawals are open today.'
    : 'Investment wallet withdrawals are available only from the 1st through the 3rd day of each month.';
?>

<?php if (! $readOnly): ?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-premium h-100">
            <div class="text-secondary small">Approved investment total</div>
            <div class="h3 mb-0">$<?= esc(number_format((float) ($summary['approved_total'] ?? 0), 2)) ?></div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-md-4">
        <div class="card-premium h-100">
            <div class="text-secondary small">Awaiting review</div>
            <div class="h3 mb-0"><?= (int) ($summary['pending_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-premium h-100">
            <div class="text-secondary small">Member ID</div>
            <div class="h3 mb-0"><code><?= esc((string) ($profile->member_id ?? '')) ?></code></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-premium h-100">
            <div class="text-secondary small">Daily investment earnings wallet</div>
            <div class="h3 mb-0">$<?= esc(number_format((float) $walletBalances['daily_earnings'], 2)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-premium h-100">
            <div class="text-secondary small">Direct sponsor commission wallet</div>
            <div class="h3 mb-0">$<?= esc(number_format((float) $walletBalances['sponsor_commissions'], 2)) ?></div>
        </div>
    </div>
</div>

<?php if (! $readOnly): ?>
    <div class="card-premium mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1">Withdraw Investment Earnings</h2>
            <p class="small text-secondary mb-0"><?= esc($withdrawalWindowMessage) ?></p>
        </div>
        <a class="btn btn-outline-gold" href="<?= site_url('member/investments/withdraw') ?>">Open Withdrawal Page</a>
    </div>
<?php endif; ?>

<?php if (! $readOnly): ?>
    <div class="card-premium mb-4">
        <h1 class="h5 mb-2">Submit an Investment</h1>
        <p class="text-secondary">Minimum amount: <strong>$100.00 USD</strong>. Enter the payment transaction reference. After approval, your original principal accrues a simple 8% monthly for up to 25 months, divided into daily amounts by each calendar month's day count. Your direct sponsor receives a one-time 5% commission.</p>
        <?php if (! empty($paymentSettings['tron_usdt_address']) || ! empty($paymentQrUrl)): ?>
            <div class="alert alert-info d-flex flex-wrap gap-3 align-items-center">
                <?php if (! empty($paymentQrUrl)): ?>
                    <img src="<?= esc($paymentQrUrl) ?>" alt="USDT payment QR"
                         style="width:160px;height:160px;object-fit:contain;background:#fff;padding:.5rem;border-radius:.5rem;">
                <?php endif; ?>
                <div>
                    <strong>Pay USDT via TRON (TRC20)</strong>
                    <?php if (! empty($paymentSettings['tron_usdt_address'])): ?>
                        <div class="mt-2">Receiving address:</div>
                        <code class="user-select-all"><?= esc($paymentSettings['tron_usdt_address']) ?></code>
                    <?php endif; ?>
                    <div class="small mt-2">Send only USDT on the TRON (TRC20) network, then enter the transaction ID below.</div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">Investment payment instructions are not configured. Contact support before sending payment.</div>
        <?php endif; ?>
        <form method="post" action="<?= site_url('member/investments') ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <label class="form-label" for="amount_usd">Amount (USD)</label>
                <input class="form-control" id="amount_usd" name="amount_usd" type="number" min="100" step="0.01"
                       value="<?= esc(old('amount_usd')) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="transaction_reference">USDT Transaction ID / TxID</label>
                <input class="form-control" id="transaction_reference" name="transaction_reference" type="text"
                       maxlength="128" value="<?= esc(old('transaction_reference')) ?>" required>
                <div class="form-text">Paste the transaction ID/hash shown by your wallet after the transfer.</div>
            </div>
            <div class="col-12">
                <button class="btn btn-gold" type="submit">Submit for Review</button>
            </div>
        </form>
        <div class="small text-secondary mt-3"><?= esc($withdrawalWindowMessage) ?> Wallet balances are tracked separately.</div>
    </div>
<?php endif; ?>

<div class="card-premium">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Investment History</h2>
        <span class="text-secondary small"><?= (int) ($summary['request_count'] ?? 0) ?> submission(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table-premium">
            <thead>
            <tr>
                <th>Reference</th>
                <th>Amount</th>
                <th>Payment Transaction Reference</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Review Note</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="6" class="text-secondary">No investment submissions yet.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><code><?= esc($row['investment_ref']) ?></code></td>
                        <td>$<?= esc(number_format((float) $row['amount_usd'], 2)) ?></td>
                        <td><?= esc($row['transaction_reference']) ?></td>
                        <td><span class="badge-status <?= esc($row['status']) ?>"><?= esc(ucfirst($row['status'])) ?></span></td>
                        <td><?= esc($row['requested_at']) ?></td>
                        <td><?= esc($row['review_note'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pager->links() ?>
</div>

<?php if (! $readOnly): ?>
<div class="card-premium mt-4">
    <h2 class="h5 mb-3">Investment Wallet History</h2>
    <div class="table-responsive">
        <table class="table-premium">
            <thead><tr><th>Date</th><th>Type</th><th>Investment</th><th>Amount</th></tr></thead>
            <tbody>
            <?php if ($walletRows === []): ?>
                <tr><td colspan="4" class="text-secondary">No wallet entries yet.</td></tr>
            <?php else: ?>
                <?php foreach ($walletRows as $entry): ?>
                    <tr>
                        <td><?= esc((string) ($entry['accrual_date'] ?? $entry['created_at'])) ?></td>
                        <td><?= esc(match ($entry['reward_type']) {
                            'daily_earning' => 'Daily investment earning',
                            'investment_wallet_withdrawal' => 'Investment wallet withdrawal',
                            default => 'Direct sponsor commission',
                        }) ?></td>
                        <td><code><?= esc((string) $entry['investment_ref']) ?></code></td>
                        <td>$<?= esc(number_format((float) $entry['amount_usd'], 8)) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
