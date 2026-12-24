<?= $this->extend('layouts/member') ?>
<?= $this->section('content') ?>

<div class="card-premium mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="page-subtitle mb-1">Investment Wallet</p>
            <h1 class="h4 mb-1">Withdraw Earnings</h1>
            <div class="text-secondary">Member ID <code><?= esc((string) ($profile->member_id ?? '')) ?></code></div>
        </div>
        <a class="btn btn-outline-gold" href="<?= site_url('member/investments') ?>">Back to Investments</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-premium h-100">
            <div class="text-secondary small">Available investment earnings</div>
            <div class="h3 mb-0">$<?= esc(number_format((float) $availableBalance, 8)) ?></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-premium h-100">
            <div class="text-secondary small">Withdrawal window</div>
            <div class="h5 mb-0"><?= $withdrawalWindowOpen ? 'Open — day 1 through 3' : 'Available only on days 1–3' ?></div>
        </div>
    </div>
</div>

<?php if ($withdrawalWindowOpen): ?>
    <div class="card-premium">
        <h2 class="h5 mb-2">Submit Withdrawal</h2>
        <p class="small text-secondary">Withdrawals are available only from the 1st through the 3rd day of each month.</p>
        <form method="post" action="<?= site_url('member/investments/withdraw') ?>" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-5">
                <label class="form-label" for="withdraw_amount_usd">Amount (USD)</label>
                <input class="form-control" id="withdraw_amount_usd" name="amount_usd" type="number" min="0.00000001"
                       step="0.00000001" max="<?= esc($availableBalance) ?>" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button class="btn btn-gold" type="submit" <?= (float) $availableBalance <= 0 ? 'disabled' : '' ?>>Withdraw</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="alert alert-warning">The investment withdrawal window is closed. You can withdraw during the first three days of the month.</div>
<?php endif; ?>

<?= $this->endSection() ?>
